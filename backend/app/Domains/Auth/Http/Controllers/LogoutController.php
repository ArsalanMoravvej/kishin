<?php

namespace App\Domains\Auth\Http\Controllers;

use App\Domains\Auth\Actions\LogoutAction;
use App\Domains\Auth\Http\Resources\LogoutResource;
use App\Domains\Ship\Http\Controllers\ParentController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

final class LogoutController extends ParentController
{
    public function __invoke(Request $request, LogoutAction $action): LogoutResource
    {
        abort_if(Auth::guest(), 401, __('auth.unauthenticated'));

        $action->handle($request->session());

        return new LogoutResource(Auth::check());
    }
}
