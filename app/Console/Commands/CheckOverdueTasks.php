<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Task;
use Illuminate\Support\Facades\Http;
use Carbon\Carbon;

class CheckOverdueTasks extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'tasks:check-overdue';

    /**
     * The console command description.
     */
    protected $description = 'Check overdue tasks using Django service';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Checking overdue tasks...');

        // Fetch tasks which are not DONE
        $tasks = Task::where('status', '!=', 'DONE')->get([
            'id',
            'status',
            'due_date'
        ]);

        if ($tasks->isEmpty()) {
            $this->info('No tasks to check.');
            return;
        }

        // Call Django service
        $response = Http::post('http://127.0.0.1:8000/check-overdue', [
            'tasks' => $tasks
        ]);

        if ($response->failed()) {
            $this->error('Django service failed');
            return;
        }

        $overdueTaskIds = $response->json('overdue_task_ids');

        if (!empty($overdueTaskIds)) {
            Task::whereIn('id', $overdueTaskIds)
                ->update(['status' => 'OVERDUE']);

            $this->info('Marked overdue tasks: ' . implode(',', $overdueTaskIds));
        } else {
            $this->info('No overdue tasks found.');
        }
    }
}
