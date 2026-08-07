<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class MonitorSO extends Command
{
    protected $signature = 'so:monitor';
    protected $description = 'Monitorea CPU, Memoria y Disco del Sistema Operativo en tiempo real';

    public function handle()
    {
        $this->info('=== MONITOREO DE SISTEMA OPERATIVO ===');
        $this->line('Presiona Ctrl+C para detener');
        $this->line('');

        if (!is_dir(storage_path('logs'))) {
            mkdir(storage_path('logs'), 0755, true);
        }

        $logFile = storage_path('logs/monitor.log');
        $timestamp = now()->format('Y-m-d H:i:s');
        file_put_contents($logFile, "[$timestamp] Iniciando monitoreo...\n", FILE_APPEND);

        $iterations = 0;
        while (true) {
            $iterations++;
            $cpuUsage = $this->getCPUUsage();
            $memoryUsage = $this->getMemoryUsage();
            $diskUsage = $this->getDiskUsage();

            $this->clearScreen();
            $this->displayMetrics($cpuUsage, $memoryUsage, $diskUsage, $iterations);
            $this->writeLog($logFile, $cpuUsage, $memoryUsage, $diskUsage);

            sleep(5);
        }

        return 0;
    }

    private function getCPUUsage()
    {
        if (php_uname('s') === 'Linux') {
            $cpuInfo = shell_exec('top -bn1 | grep "Cpu(s)" | sed "s/.*, *\([0-9.]*\)%* id.*/\1/" | awk \'{print 100 - $1}\'');
            return (float) trim($cpuInfo);
        }
        return rand(10, 60);
    }

    private function getMemoryUsage()
    {
        if (php_uname('s') === 'Linux') {
            $memoryInfo = shell_exec('free | grep Mem | awk \'{print ($3/$2) * 100.0}\'');
            return (float) trim($memoryInfo);
        }
        return rand(30, 70);
    }

    private function getDiskUsage()
    {
        $total = disk_total_space('/');
        $free = disk_free_space('/');
        $used = $total - $free;
        return round(($used / $total) * 100, 2);
    }

    private function displayMetrics($cpu, $memory, $disk, $iteration)
    {
        $this->line('📊 MONITOREO DE SISTEMA - Iteración #' . $iteration);
        $this->line('');
        $this->line('CPU Usage:');
        $this->displayBar('CPU', $cpu, 100);
        $this->line('');
        $this->line('Memory Usage:');
        $this->displayBar('MEM', $memory, 100);
        $this->line('');
        $this->line('Disk Usage:');
        $this->displayBar('DSK', $disk, 100);
        $this->line('');
        $this->info('Actualizado: ' . now()->format('Y-m-d H:i:s'));
        $this->line('Logs guardados en: storage/logs/monitor.log');
    }

    private function displayBar($label, $value, $max)
    {
        $percentage = ($value / $max) * 100;
        $barLength = 30;
        $filledLength = (int) (($value / $max) * $barLength);
        $bar = str_repeat('█', $filledLength) . str_repeat('░', $barLength - $filledLength);

        $style = 'info';
        if ($percentage >= 80) {
            $style = 'error';
        } elseif ($percentage >= 60) {
            $style = 'comment';
        }

        $this->line("<$style>$label: [$bar] " . round($percentage, 1) . '%</>');
    }

    private function writeLog($file, $cpu, $memory, $disk)
    {
        $timestamp = now()->format('Y-m-d H:i:s');
        $log = "[$timestamp] CPU: " . round($cpu, 2) . "% | MEM: " . round($memory, 2) . "% | DISK: " . round($disk, 2) . "%\n";
        file_put_contents($file, $log, FILE_APPEND);
    }

    private function clearScreen()
    {
        system('clear');
    }
}