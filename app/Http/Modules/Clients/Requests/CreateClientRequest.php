<?php

namespace App\Http\Modules\Clients\Requests;

use App\Http\Bases\BaseFormRequest;
use App\Http\Modules\Clients\Models\Client;
use Illuminate\Validation\Rule;

/** También sirve para editar (la ruta trae `id`). Las fotos van por multipart. */
class CreateClientRequest extends BaseFormRequest
{
    public function rules(): array
    {
        $photo = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:6144'];
        $rules = [
            // Lo genera el celular al registrar sin señal: si llega dos veces no se repite.
            'id' => ['nullable', 'uuid'],
            'document_number' => ['required', 'regex:/^\d{5,10}$/', Rule::unique(Client::class, 'document_number')->ignore($this->route('id'))],
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'digits:10'],
            'occupation' => ['nullable', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:160'],
            'neighborhood' => ['nullable', 'string', 'max:80'],
            'reference_name' => ['nullable', 'string', 'max:120'],
            'reference_phone' => ['nullable', 'digits:10'],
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
            'document_number' => 'cédula',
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
            'document_photo' => 'foto de la cédula',
            'house_photo' => 'foto de la casa',
            'business_photo' => 'foto del negocio',
            'is_blocked' => 'bloqueo',
        ];
    }

    public function messages(): array
    {
        return [
            'document_number.unique' => 'Ya hay un cliente con esa cédula.',
            'document_number.regex' => 'La cédula lleva solo números (entre 5 y 10).',
            'is_blocked.prohibited' => 'No tienes permiso para bloquear clientes.',
        ];
    }
}
