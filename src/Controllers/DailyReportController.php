<?php
/**
 * CONTROLLER: DailyReportController  |  Story: #40
 * BCE Layer : Control
 */
class DailyReportController
{
    public function generate(string $date = ''): PlatformReport
    {
        return PlatformManagement::dailyReport($date);
    }
}
