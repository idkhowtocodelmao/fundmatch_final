<?php
/**
 * CONTROLLER: WeeklyReportController  |  Story: #41
 * BCE Layer : Control
 */
class WeeklyReportController
{
    public function generate(string $weekStart = ''): PlatformReport
    {
        return PlatformManagement::weeklyReport($weekStart);
    }
}
