<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\User;
use App\Models\UserActivity;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

/**
 * Generate User Activity Report Job
 *
 * Queued job to generate user activity reports in CSV or PDF format.
 * Processes activity data and stores the report file, then notifies the user.
 */
class GenerateUserActivityReport implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /**
     * The number of times the job may be attempted.
     *
     * @var int
     */
    public int $tries = 3;

    /**
     * The number of seconds to wait before retrying the job.
     *
     * @var int
     */
    public int $backoff = 30;

    /**
     * The maximum number of seconds the job can run before timing out.
     *
     * @var int
     */
    public int $timeout = 300; // 5 minutes for large reports

    /**
     * Create a new job instance.
     *
     * @param \App\Models\User $user The user to generate the report for
     * @param \Carbon\Carbon $startDate Start date for the report
     * @param \Carbon\Carbon $endDate End date for the report
     * @param string $format Report format (csv or pdf)
     * @param \App\Models\User|null $requestedBy User who requested the report
     */
    public function __construct(
        public User $user,
        public Carbon $startDate,
        public Carbon $endDate,
        public string $format = 'csv',
        public ?User $requestedBy = null
    ) {
        // Set queue name
        $this->onQueue('reports');
    }

    /**
     * Execute the job.
     *
     * Generates the activity report and notifies the user when complete.
     *
     * @return void
     * @throws \Exception
     */
    public function handle(): void
    {
        try {
            Log::info('Generating user activity report', [
                'user_id' => $this->user->id,
                'start_date' => $this->startDate->toDateString(),
                'end_date' => $this->endDate->toDateString(),
                'format' => $this->format,
            ]);

            // Fetch user activities within the date range
            $activities = UserActivity::where('user_id', $this->user->id)
                ->whereBetween('created_at', [$this->startDate, $this->endDate])
                ->orderBy('created_at', 'desc')
                ->get();

            // Generate report based on format
            $filePath = match ($this->format) {
                'csv' => $this->generateCsvReport($activities),
                'pdf' => $this->generatePdfReport($activities),
                default => throw new \InvalidArgumentException("Unsupported format: {$this->format}"),
            };

            Log::info('User activity report generated successfully', [
                'user_id' => $this->user->id,
                'file_path' => $filePath,
                'activities_count' => $activities->count(),
            ]);

            // Send notification to the user who requested the report
            $this->notifyUser($filePath);

        } catch (\Exception $e) {
            Log::error('Failed to generate user activity report', [
                'user_id' => $this->user->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            throw $e;
        }
    }

    /**
     * Generate CSV format report.
     *
     * @param \Illuminate\Support\Collection $activities
     * @return string File path
     * @throws \Exception
     */
    private function generateCsvReport($activities): string
    {
        $fileName = sprintf(
            'user_activity_report_%s_%s_to_%s.csv',
            $this->user->id,
            $this->startDate->format('Y-m-d'),
            $this->endDate->format('Y-m-d')
        );

        $filePath = "reports/activities/{$fileName}";

        // Create CSV content
        $csvContent = [];
        $csvContent[] = ['Date/Time', 'Activity Type', 'Description', 'IP Address', 'User Agent'];

        foreach ($activities as $activity) {
            $csvContent[] = [
                $activity->created_at->format('Y-m-d H:i:s'),
                $activity->activity_type ?? 'N/A',
                $activity->description ?? 'N/A',
                $activity->ip_address ?? 'N/A',
                $activity->user_agent ?? 'N/A',
            ];
        }

        // Convert to CSV string
        $csvString = '';
        foreach ($csvContent as $row) {
            $csvString .= implode(',', array_map(function ($field) {
                return '"' . str_replace('"', '""', $field) . '"';
            }, $row)) . "\n";
        }

        // Store the CSV file
        Storage::put($filePath, $csvString);

        return $filePath;
    }

    /**
     * Generate PDF format report.
     *
     * @param \Illuminate\Support\Collection $activities
     * @return string File path
     * @throws \Exception
     */
    private function generatePdfReport($activities): string
    {
        $fileName = sprintf(
            'user_activity_report_%s_%s_to_%s.pdf',
            $this->user->id,
            $this->startDate->format('Y-m-d'),
            $this->endDate->format('Y-m-d')
        );

        $filePath = "reports/activities/{$fileName}";

        // For PDF generation, you would typically use a library like DomPDF or TCPDF
        // This is a placeholder implementation
        // In production, use: $pdf = PDF::loadView('reports.user-activity', compact('activities', 'user'));

        $htmlContent = $this->generateHtmlReport($activities);

        // Store as HTML for now (in production, convert to PDF)
        Storage::put($filePath, $htmlContent);

        return $filePath;
    }

    /**
     * Generate HTML content for the report.
     *
     * @param \Illuminate\Support\Collection $activities
     * @return string
     */
    private function generateHtmlReport($activities): string
    {
        $html = "<html><head><title>User Activity Report</title></head><body>";
        $html .= "<h1>User Activity Report</h1>";
        $html .= "<p>User: {$this->user->full_name} ({$this->user->email})</p>";
        $html .= "<p>Period: {$this->startDate->format('Y-m-d')} to {$this->endDate->format('Y-m-d')}</p>";
        $html .= "<table border='1'><tr><th>Date/Time</th><th>Activity</th><th>Description</th></tr>";

        foreach ($activities as $activity) {
            $html .= "<tr>";
            $html .= "<td>{$activity->created_at->format('Y-m-d H:i:s')}</td>";
            $html .= "<td>{$activity->activity_type}</td>";
            $html .= "<td>{$activity->description}</td>";
            $html .= "</tr>";
        }

        $html .= "</table></body></html>";

        return $html;
    }

    /**
     * Notify the user about the completed report.
     *
     * @param string $filePath
     * @return void
     */
    private function notifyUser(string $filePath): void
    {
        $recipient = $this->requestedBy ?? $this->user;

        // In production, send an actual notification
        Log::info('Report ready for download', [
            'recipient_id' => $recipient->id,
            'file_path' => $filePath,
        ]);

        // Example: Notification::send($recipient, new ReportReadyNotification($filePath));
    }

    /**
     * Handle a job failure.
     *
     * @param \Throwable $exception
     * @return void
     */
    public function failed(\Throwable $exception): void
    {
        Log::critical('User activity report generation failed after all retries', [
            'user_id' => $this->user->id,
            'error' => $exception->getMessage(),
            'attempts' => $this->attempts(),
        ]);

        // Notify user of failure
        $recipient = $this->requestedBy ?? $this->user;
        Log::error('Report generation failed', [
            'recipient_id' => $recipient->id,
            'user_id' => $this->user->id,
        ]);
    }

    /**
     * Get the tags that should be assigned to the job.
     *
     * @return array<int, string>
     */
    public function tags(): array
    {
        return ['report', 'activity', "user:{$this->user->id}"];
    }
}
