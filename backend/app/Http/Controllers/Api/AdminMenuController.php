<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Services\MenuAdminService;
use App\Services\MenuLinkCheckService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class AdminMenuController extends Controller
{
    use ApiResponse;

    public function __construct(
        private MenuAdminService $menus,
        private MenuLinkCheckService $linkCheck,
    ) {
    }

    public function index()
    {
        return $this->successResponse($this->menus->listMenus(), api_message('menus_retrieved_successfully'));
    }

    public function show(Menu $menu)
    {
        return $this->successResponse($this->menus->menuDetail($menu), api_message('menu_retrieved_successfully'));
    }

    public function syncItems(Request $request, Menu $menu)
    {
        $validated = $request->validate([
            'items' => 'required|array',
        ]);

        $this->menus->syncItems($menu, $validated['items']);

        return $this->successResponse($this->menus->menuDetail($menu->fresh()), api_message('menu_items_saved_successfully'));
    }

    public function linkCheck(Menu $menu)
    {
        return $this->successResponse(
            $this->linkCheck->checkMenu($menu), api_message('link_check_completed'),
        );
    }

    public function destroy(Menu $menu)
    {
        $this->menus->assertCanDelete($menu);
        $menu->delete();

        return $this->successResponse(null, api_message('menu_deleted_successfully'));
    }
}