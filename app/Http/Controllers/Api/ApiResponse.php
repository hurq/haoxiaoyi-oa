<?php

namespace App\Http\Controllers\Api;

trait ApiResponse
{
    protected function ok($data = null, string $msg = 'ok')
    {
        return response()->json(['code' => 0, 'msg' => $msg, 'data' => $data]);
    }

    protected function fail(string $msg, int $code = 400, int $http = 200)
    {
        return response()->json(['code' => $code, 'msg' => $msg, 'data' => null], $http);
    }
}