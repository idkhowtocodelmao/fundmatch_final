<?php
/**
 * CONTROLLER: ViewClosedFRAController  |  Story: #23
 * BCE Layer : Control
 */
class ViewClosedFRAController
{
    public function viewClosedFRA(string $frId, string $id): Fundraiser
    {
        return Fundraiser::assertOwned($frId, $id);
    }
}
