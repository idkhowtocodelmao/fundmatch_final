<?php
/**
 * CONTROLLER: ViewCategoryController  |  Story: #34
 * BCE Layer : Control
 */
class ViewCategoryController
{
    public function viewCategory(string $id): FraCategory
    {
        return PlatformManagement::assertCategoryExists($id);
    }
}
