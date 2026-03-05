<?php

namespace App\Traits;

trait FormatResponse
{
	/**
     * .
     * 
     * @access public
     * @return \Illuminate\Http\Response
     */
	public function successResponse(String $message): \Illuminate\Http\Response
	{
		return response([
            'success' => true,
            'type' => "success",
            'message' => $message
        ], 200);
	}

	/**
     * .
     * 
     * @access public
     * @return \Illuminate\Http\Response
     */
	public function warningResponse(String $message): \Illuminate\Http\Response
	{
		return response([
            'success' => false,
            'type' => "warning",
            'message' => $message
        ], 403);
	}

	/**
     * .
     * 
     * @access public
     * @return \Illuminate\Http\Response
     */
	public function errorResponse(String $message): \Illuminate\Http\Response
	{
		return response([
            'success' => false,
            'type' => "error",
            'message' => $message
        ], 404);
	}
}