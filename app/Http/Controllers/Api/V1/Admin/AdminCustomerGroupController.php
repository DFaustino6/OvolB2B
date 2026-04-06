<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\CustomerGroup;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AdminCustomerGroupController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'code' => 'required|string|max:50|unique:customer_groups,code',
        ]);

        $group = CustomerGroup::create(['code' => strtoupper(trim($request->input('code')))]);

        return response()->json(['data' => ['id' => $group->id, 'code' => $group->code]], 201);
    }

    public function update(Request $request, int $id)
    {
        $group = CustomerGroup::findOrFail($id);

        $request->validate([
            'code' => 'required|string|max:50|unique:customer_groups,code,' . $id,
        ]);

        $group->update(['code' => strtoupper(trim($request->input('code')))]);

        return response()->json(['data' => ['id' => $group->id, 'code' => $group->code]]);
    }

    public function destroy(int $id): Response
    {
        $group = CustomerGroup::findOrFail($id);

        if ($group->companies()->exists()) {
            abort(422, 'Cannot delete a group that is assigned to companies.');
        }

        $group->delete();

        return response()->noContent();
    }
}
