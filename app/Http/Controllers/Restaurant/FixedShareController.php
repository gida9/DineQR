<?php
namespace App\Http\Controllers\Restaurant;
use App\Http\Controllers\Controller;
use App\Models\Restaurant\QrRestaurant;
use App\Enums\RestaurantRole;
use App\Services\Restaurant\BillingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
final class FixedShareController extends Controller {
    private function locked(QrRestaurant $restaurant, int $session, int $user): QrRestaurant {
        $r=QrRestaurant::query()->lockForUpdate()->findOrFail($restaurant->id);
        $m=DB::table('qr_restaurant_users')->where('restaurant_id',$r->id)->where('user_id',$user)->where('is_active',true)->first();
        abort_unless($r->is_active && RestaurantRole::tryFrom($m?->role ?? '')?->allows('payments.manage'),403);
        $s=$r->sessions()->findOrFail($session);
        $r->tables()->lockForUpdate()->findOrFail($s->table_id);
        $s=$r->sessions()->lockForUpdate()->findOrFail($session);
        abort_unless($s->status==='open',422);
        return $r;
    }
    public function create(Request $request,QrRestaurant $restaurant,int $session,BillingService $billing) {
        $data=$request->validate(['parts'=>'required|integer|min:2|max:20']);
        DB::transaction(function() use($restaurant,$session,$request,$billing,$data){
            $r=$this->locked($restaurant,$session,$request->user()->id);
            abort_if(DB::table('qr_table_bill_shares')->where('restaurant_id',$r->id)->where('session_id',$session)->exists(),422,'Shares already exist.');
            $bill=$billing->bill($r,$session);
            abort_unless($bill['canSettle'] && $bill['remaining'] >= $data['parts'],422,'Serve all orders before splitting.');
            $base=intdiv($bill['remaining'],$data['parts']);
            $extra=$bill['remaining'] % $data['parts'];
            for($i=1;$i<=$data['parts'];$i++) {
                DB::table('qr_table_bill_shares')->insert(['restaurant_id'=>$r->id,'session_id'=>$session,'reference'=>(string)Str::uuid(),'number'=>$i,'amount_cents'=>$base+($i<=$extra?1:0),'created_at'=>now(),'updated_at'=>now()]);
            }
        },3);
        return back()->with('success',__('Fixed shares created.'));
    }
    public function pay(Request $request,QrRestaurant $restaurant,int $session,int $share,BillingService $billing) {
        $data=$request->validate(['method'=>'required|in:cash,card']);
        $billing->payment($restaurant,$session,$data,$request->user()->id,$share);
        return back()->with('success',__('Share payment recorded.'));
    }
    public function cancel(Request $request,QrRestaurant $restaurant,int $session) {
        DB::transaction(function() use($request,$restaurant,$session){
            $r=$this->locked($restaurant,$session,$request->user()->id);
            $q=DB::table('qr_table_bill_shares')->where('restaurant_id',$r->id)->where('session_id',$session);
            abort_if((clone $q)->whereNotNull('paid_at')->exists(),422,'Paid shares cannot be cancelled.');
            $q->delete();
        },3);
        return back()->with('success',__('Unpaid split cancelled.'));
    }
}
