<?php

namespace App\Http\Modules\Clients\Requests;

use App\Http\Bases\BaseFormRequest;
use App\Http\Modules\Clients\Models\Client;
use App\Support\Country;
use Illuminate\Validation\Rule;

/** También sirve para editar (la ruta trae `id`). Las fotos van por multipart. */
class CreateClientRequest extends BaseFormRequest
{
    public function rules(): array
    {
        $country = Country::current();
        $photo = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:6144'];
        $rules = [
            // Lo genera el celular al registrar sin señal: si llega dos veces no se repite.
            'id' => ['nullable', 'uuid'],
            'document_number' => ['required', 'max:20', $country->documentRule(), Rule::unique(Client::class, 'document_number')->ignore($this->route('id'))],
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', $country->phoneRule()],
            'occupation' => ['nullable', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:160'],
            'neighborhood' => ['nullable', 'string', 'max:80'],
            'reference_name' => ['nullable', 'string', 'max:120'],
            'reference_phone' => ['nullable', $country->phoneRule()],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'location_accuracy' => ['nullable', 'integer', 'min:0'],
            'is_blocked' => [Rule::prohibitedIf(fn () => ! $this->user()->can('clients-block')), 'nullable', 'boolean'],
        ];
        foreach (Client::PHOTOS as $field) {
            $rules[$field] = $photo;
            $rules['remove_'.$field] = ['nullable', 'boolean'];
        }

        return $rules;
    }

    public function attributes(): array
    {
        return [
            'document_number' => Country::current()->documentName(),
            'name' => 'nombre',
            'phone' => 'celular',
            'occupation' => 'negocio u oficio',
            'address' => 'dirección',
            'neighborhood' => 'barrio',
            'reference_name' => 'nombre de la referencia',
            'reference_phone' => 'celular de la referencia',
            'latitude' => 'ubicación',
            'longitude' => 'ubicación',
            'photo' => 'foto del cliente',
            'document_photo' => 'foto '.Country::current()->documentName('del'),
            'house_photo' => 'foto de la casa',
            'business_photo' => 'foto del negocio',
            'is_blocked' => 'bloqueo',
        ];
    }

    public function messages(): array
    {
        return [
            'document_number.unique' => 'Ya hay un cliente con '.Country::current()->documentName('ese').'.',
            'document_number.regex' => Country::current()->documentMessage(),
            'is_blocked.prohibited' => 'No tienes permiso para bloquear clientes.',
        ];
    }
}
