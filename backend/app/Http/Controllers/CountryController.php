<?php

namespace App\Http\Controllers;

use App\Http\Resources\CountryResource;
use App\Support\Countries;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CountryController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return CountryResource::collection(Countries::all());
    }
}
