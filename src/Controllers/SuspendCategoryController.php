<?php
/**
 * CONTROLLER: SuspendCategoryController  |  Story: #36
 * BCE Layer : Control
 */
class SuspendCategoryController
{
    public function suspendCategory(string $id): FraCategory
    {
        return PlatformManagement::suspendCategory($id);
    }
}
