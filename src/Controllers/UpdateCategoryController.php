<?php
/**
 * CONTROLLER: UpdateCategoryController  |  Story: #35
 * BCE Layer : Control
 */
class UpdateCategoryController
{
    public function updateCategory(string $id, string $name = '', string $description = ''): FraCategory
    {
        return PlatformManagement::updateCategory($id, $name, $description);
    }
}
