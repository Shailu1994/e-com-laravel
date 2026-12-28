<?php

namespace App\Http\Requests;

use App\Models\Chat;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreChatMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        $chat = $this->route('chat');

        return $chat instanceof Chat
            && $this->user()?->can('sendMessage', $chat) === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $maxKilobytes = (int) config('chat.max_file_kilobytes');
        $mimes = implode(',', config('chat.allowed_mimes'));

        return [
            'body' => ['nullable', 'string', 'max:5000'],
            'attachment' => ['nullable', 'file', 'max:'.$maxKilobytes, 'mimes:'.$mimes],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if (blank($this->input('body')) && ! $this->hasFile('attachment')) {
                $validator->errors()->add('body', 'A message or file is required.');
            }
        });
    }
}
