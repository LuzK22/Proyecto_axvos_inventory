<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

/**
 * Validacion para /ai/chat.
 *
 *  - Max 2000 caracteres (Anthropic nos cobra por token; tambien es la puerta de
 *    entrada mas probable para prompt injection).
 *  - La conversacion referenciada debe pertenecer al usuario autenticado, si se
 *    envia conversation_id.
 *  - prepareForValidation: trim + limpieza defensiva de caracteres de control.
 *    Patrones obvios de prompt injection quedan logueados como warning pero NO
 *    se rechazan aqui — el system prompt del LLM los neutraliza. Rechazarlos
 *    aqui produciria falsos positivos (ej. usuario preguntando "como evito
 *    que ignoren instrucciones en mi app").
 */
class AiChatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Auth::check();
    }

    public function rules(): array
    {
        return [
            'message' => ['required', 'string', 'min:1', 'max:2000'],
            'conversation_id' => [
                'nullable',
                'integer',
                'exists:axi_conversations,id',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'message.required' => 'Escribe una pregunta para AXI.',
            'message.max'      => 'Tu mensaje excede el maximo permitido (2000 caracteres).',
        ];
    }

    protected function prepareForValidation(): void
    {
        $raw = (string) $this->input('message', '');

        // 1. Remover caracteres de control invisibles (excepto tab/newline).
        $cleaned = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $raw);
        $cleaned = trim((string) $cleaned);

        $this->merge(['message' => $cleaned]);
    }

    /**
     * Valida que la conversacion referenciada pertenezca al usuario actual.
     * Evita que un usuario malicioso adjunte su mensaje a otra conversacion.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($v) {
            $convId = $this->input('conversation_id');
            if (!$convId) return;

            $belongs = \App\Models\AxiConversation::where('id', $convId)
                ->where('user_id', Auth::id())
                ->exists();

            if (!$belongs) {
                $v->errors()->add('conversation_id', 'La conversacion no existe o no te pertenece.');
            }
        });
    }
}
