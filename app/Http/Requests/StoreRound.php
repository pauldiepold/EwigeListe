<?php

namespace App\Http\Requests;

use App\Models\Group;
use App\Models\LiveRound;
use App\Models\Round;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreRound extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'players' => 'required|between:'.Round::MIN_PLAYERS.','.Round::MAX_PLAYERS.'|array',
            'players.*' => 'exists:players,id',
            'groups' => 'array',
            'groups.*' => 'exists:groups,id',
            'liveGame' => 'required|boolean',
            ...array_fill_keys(array_keys(LiveRound::RULE_DEFAULTS), 'sometimes|boolean'),
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            if (collect($this->input('players'))->unique()->count() != collect($this->input('players'))->count()) {
                $validator->errors()->add('players', 'Jede Person darf nur einmal ausgewählt werden!');
            }

            if (! collect($this->input('players'))->contains(auth()->user()->player->id)) {
                $validator->errors()->add('players', 'Du selbst musst Teil der Runde sein!');
            }

            $this->validateGroups($validator);
        });
    }

    /**
     * Eine Runde darf nur offenen Listen hinzugefügt werden, in denen mindestens einer ihrer Spieler Mitglied ist.
     * Die Ewige Liste ist davon ausgenommen, sie wird immer angehängt.
     */
    private function validateGroups(Validator $validator): void
    {
        $playerIds = collect($this->input('players'));

        $groups = Group::query()
            ->whereIn('id', collect($this->input('groups')))
            ->whereKeyNot(Group::EWIGE_LISTE_ID)
            ->get();

        foreach ($groups as $group) {
            if ($group->closed) {
                $validator->errors()->add('groups', "Die Liste {$group->name} ist geschlossen.");
            } elseif (! $group->hasAnyPlayer($playerIds)) {
                $validator->errors()->add('groups', "Niemand aus der Runde ist Mitglied der Liste {$group->name}.");
            }
        }
    }

    /**
     * Die Regeln der Live-Runde, ergänzt um den Standard.
     *
     * @return array<string, bool>
     */
    public function liveRules(): array
    {
        return LiveRound::normalizeRules($this->safe()->only(array_keys(LiveRound::RULE_DEFAULTS)));
    }

    public function messages()
    {
        return [
            'players.between' => 'Eine Runde braucht '.Round::MIN_PLAYERS.' bis '.Round::MAX_PLAYERS.' Personen.',
        ];
    }
}
