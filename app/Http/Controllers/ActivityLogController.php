<?php

namespace App\Http\Controllers;
use Spatie\Activitylog\Models\Activity;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    //
    public function index(Request $request){
        $query=Activity::with(['causer','subject'])->where('tenant_id',auth()->user()->tenant_id)->latest();
        if ($request->filled('event')) {
            $query->where('event', $request->event); // created, updated, deleted
        }

        if ($request->filled('search')) {
            $query->where('description', 'like', '%' . $request->search . '%');
        }

        $logs = $query->paginate(20)->withQueryString();

        return view('audit-logs.index', compact('logs'));
    }
}
