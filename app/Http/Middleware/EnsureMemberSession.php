<?php

namespace App\Http\Middleware;

use App\Models\Member;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureMemberSession
{
    public function handle(Request $request, Closure $next): Response
    {
        $member = Member::query()
            ->whereKey($request->session()->get('member_id'))
            ->where('status', 'active')
            ->first();

        if (!$member) {
            $request->session()->forget('member_id');

            return redirect()->route('member.login');
        }

        $request->attributes->set('member', $member);

        return $next($request);
    }
}
