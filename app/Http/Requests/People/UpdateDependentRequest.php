<?php

namespace App\Http\Requests\People;

class UpdateDependentRequest extends StoreDependentRequest
{
    // Authorization matches StoreDependentRequest (employees.manage on the
    // route employee). The controller verifies the dependent belongs to that
    // employee and returns 404 when the pairing is wrong.
}
