<?php

namespace App\Http\Controllers\Admin\Seragam;

use App\Http\Controllers\Controller;
use App\Policies\Admin\Seragam\BaseSeragamPolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;

abstract class BaseSeragamController extends Controller
{
    /**
     * Menerapkan middleware role bagian seragam dan authorizeResource secara DRY.
     *
     * @param  class-string<Model>  $modelClass
     */
    protected function configureSeragamAuthorization(string $modelClass, string $parameter): void
    {
        $this->middleware('role:'.implode('|', BaseSeragamPolicy::ALLOWED_ROLES));
        $this->authorizeResource($modelClass, $parameter);
    }

    protected function redirectSuccess(string $route, string $message): RedirectResponse
    {
        return redirect()->route($route)->with('success', $message);
    }

    protected function redirectError(string $route, string $message): RedirectResponse
    {
        return redirect()->route($route)->with('error', $message);
    }
}
