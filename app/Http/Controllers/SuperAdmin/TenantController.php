<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Doctor;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\Request;

class TenantController extends Controller
{
    public function index(Request $request){
        $platformStats=[
            'total_tenants'=>Tenant::count(),
            'active_tenants'=>Tenant::where('is_active',true)->count(),
            'total_doctors'=>Doctor::withoutGlobalScopes()->count(),
            'total_patients'=>Patient::withoutGlobalScopes()->count(),
            'total_revenue'=>Invoice::withoutGlobalScopes()->sum('paid_amount'),


        ];
        $query=Tenant::withCount([
           'users'=>fn($q)=>$q->withoutGlobalScopes(),
            'doctors'=>fn($q)=>$q->withoutGlobalScopes(),
            'patients'=>fn($q)=>$q->withoutGlobalScopes(),
            'appointments'=>fn($q)=>$q->withoutGlobalScopes(),
        ])->latest();
        if($request->filled('search')){
            $search=$request->search;
            $query->where(function($q) use ($search){
                $q->where('name','like',"%{$search}%")
                    ->orWhere('slug','like',"%{$search}%");

            });
        }

        if($request->filled('status')){
            $query->where('is_active',$request->filled('status'));
        }
        $tenants=$query->paginate(10)->withQueryString();
        return view('super-admin.tenants.index',compact('tenants','platformStats'));
    }
    public function show(Tenant $tenant){
        $tenant->loadCount([

            'doctors'=>fn($q)=>$q->withoutGlobalScopes(),
            'patients'=>fn($q)=>$q->withoutGlobalScopes(),
            'appointments'=>fn($q)=>$q->withoutGlobalScopes(),
        ]);
        $collectedRevenue=Invoice::withoutGlobalScopes()
            ->where('tenant_id',$tenant->id)
            ->sum('paid_amount');
        $staff=User::withoutGlobalScopes()
            ->where('tenant_id',$tenant->id)
            ->latest()
        ->get();

        return view('super-admin.tenants.show',compact('tenant','collectedRevenue','staff'));
    }
    public function toggleStatus(Tenant $tenant){
        $tenant->update([
           'is_active'=>!$tenant->is_active,
        ]);
        $state=$tenant->is_active?'activated':'suspended';
        return back()->with('success',"Clinic '{$tenant->name}' has been{$state}");
    }
    public function updatePlan(Request $request,Tenant $tenant){
        $validated=$request->validate([
           'plan'=>['required','in:starter,growth,enterprise'],
        ]);
        $tenant->update([
            'plan'=>$validated['plan'],
        ]);
        return back()->with('success',"Plan '{$tenant->name}' updated to ".ucfirst($validated['plan']));

    }
}
