<?php

declare(strict_types=1);

namespace Modules\TourBooking\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ServiceRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation()
    {
        // Convert textarea strings to arrays for fields that need it
        $textareaFields = ['included', 'excluded'];

        foreach ($textareaFields as $field) {
            if ($this->has($field) && is_string($this->input($field))) {
                $this->merge([
                    $field => $this->convertTextareaToArray($this->input($field))
                ]);
            }
        }

        // Çoxlu etiket: parallel label_texts[] + label_colors[] → badges [{text,color}]
        $labelTexts = (array) $this->input('label_texts', []);
        $labelColors = (array) $this->input('label_colors', []);
        $badges = [];
        foreach ($labelTexts as $i => $t) {
            $t = trim((string) $t);
            if ($t === '') {
                continue; // boş sətirləri buraxma
            }
            $badges[] = [
                'text'  => mb_substr($t, 0, 50),
                'color' => isset($labelColors[$i]) ? trim((string) $labelColors[$i]) : '',
            ];
        }
        $this->merge(['badges' => !empty($badges) ? $badges : null]);

        // "Наши гости после курса": textarea (one point per line) → results JSON array
        if ($this->has('results_text')) {
            $lines = preg_split('/\r\n|\r|\n/', (string) $this->input('results_text'));
            $results = [];
            foreach ($lines as $line) {
                $line = trim(preg_replace('/^\s*[✓✔•\-]+\s*/u', '', $line));
                if ($line !== '') {
                    $results[] = mb_substr($line, 0, 255);
                }
            }
            $this->merge(['results' => !empty($results) ? $results : null]);
        }

        // "Подходит вам если..." / "Возможно, не подходит если...": textarea (one point per line) → JSON arrays
        foreach (['suitable_for', 'not_suitable_for'] as $field) {
            if ($this->has($field . '_text')) {
                $items = [];
                foreach (preg_split('/\r\n|\r|\n/', (string) $this->input($field . '_text')) as $line) {
                    $line = trim(preg_replace('/^\s*[✓✔•\-]+\s*/u', '', $line));
                    if ($line !== '') {
                        $items[] = mb_substr($line, 0, 255);
                    }
                }
                $this->merge([$field => !empty($items) ? $items : null]);
            }
        }
    }

    /**
     * Convert textarea content to array (one item per line)
     */
    private function convertTextareaToArray($text): array
    {
        if (empty($text)) {
            return [];
        }

        // Split by new lines, trim whitespace, and remove empty lines
        return array_filter(
            array_map('trim', preg_split('/\r\n|\r|\n/', $text)),
            function ($item) {
                return !empty($item);
            }
        );
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array|string>
     */
    public function rules(): array
    {

        $rules = [
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
'short_description' => 'nullable|string|max:5000',
            'location' => 'nullable|string|max:255',
            'latitude' => 'nullable|string|max:30',
            'longitude' => 'nullable|string|max:30',
            'service_type_id' => 'required|exists:service_types,id',
            'destination_id' => 'nullable',
            'price_per_person' => [
                $this->boolean('is_per_person') ? 'required' : 'nullable',
                'numeric',
                'min:0'
            ],
            'full_price' => [
                $this->boolean('is_per_person') ? 'nullable' : 'required',
                'numeric',
                'min:0'
            ],
            'discount_price' => [
                'nullable',
                'numeric',
                'min:0',
                function ($attribute, $value, $fail) {
                    if ($this->boolean('is_per_person') == false && $value > $this->full_price) {
                        $fail('The discount price cannot be greater than the full price.');
                    }
                }
            ],
            'child_price' => 'nullable|numeric|min:0',
            'infant_price' => 'nullable|numeric|min:0',
            'security_deposit' => 'nullable|numeric|min:0',
            'deposit_required' => 'nullable|boolean',
            'deposit_percentage' => 'nullable|integer|min:0|max:100',
            'included' => 'nullable|array',
            'included.*' => 'string|max:1275', // Validate each item in the array
            'excluded' => 'nullable|array',
            'excluded.*' => 'string|max:1275', // Validate each item in the array
            'duration' => 'nullable|string|max:100',
            'group_size' => 'nullable|string|max:100',
            'languages' => 'nullable|array',
            'check_in_time' => 'nullable|string|max:50',
            'check_out_time' => 'nullable|string|max:50',
            'ticket' => 'nullable|string|max:255',
            'amenities' => 'nullable|array',
            'facilities' => 'nullable|array',
            'rules' => 'nullable|array',
            'safety' => 'nullable|array',
            'cancellation_policy' => 'nullable|array',
            'is_featured' => 'nullable|boolean',
            'is_popular' => 'nullable|boolean',
            'youtube_url' => ['nullable', 'string', 'max:255', 'regex:~^https?://(www\.|m\.)?(youtube\.com|youtu\.be|youtube-nocookie\.com)/~i'],
            'suitable_for' => 'nullable|array',
            'suitable_for.*' => 'nullable|string|max:255',
            'not_suitable_for' => 'nullable|array',
            'not_suitable_for.*' => 'nullable|string|max:255',
            'results' => 'nullable|array',
            'results.*' => 'nullable|string|max:255',
            'badges' => 'nullable|array',
            'badges.*.text' => 'nullable|string|max:50',
            'badges.*.color' => 'nullable|string|max:20',
            'show_on_homepage' => 'nullable|boolean',
            'status' => 'nullable|boolean',
            'is_new' => 'nullable|boolean',
            'video_url' => 'nullable|url|max:255',
            'address' => 'nullable|string',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:20',
            'website' => 'nullable|url|max:255',
            'social_links' => 'nullable|array',
            'user_id' => 'nullable|exists:users,id',
            'seo_title' => 'nullable|string|max:255',
            'seo_description' => 'nullable|string|max:500',
            'seo_keywords' => 'nullable|string|max:255',
            'lang_code' => 'nullable|string|exists:languages,lang_code',
            'room_count' => 'nullable|integer|min:0',
            'adult_count' => 'nullable|integer|min:0',
            'children_count' => 'nullable|integer|min:0',
            'tour_plan_sub_title' => 'nullable|max:255',
            'google_map_sub_title' => 'nullable|max:255',
            'google_map_url' => 'nullable',
            'is_per_person' => 'nullable',
            'procedures_per_day' => 'nullable|integer|min:0|max:50',
            'meals_included' => 'nullable|in:0,1',
            'meal_plan' => 'nullable|string|max:255',
            'price_basis' => 'nullable|in:person,room',
            'min_stay_nights' => 'nullable|integer|min:1|max:60',
            'transfer_info' => 'nullable|string|max:255',
            'stars' => 'nullable|integer|min:1|max:5',
            'pool_indoor' => 'nullable|in:0,1',
            'pool_outdoor' => 'nullable|in:0,1',
            'has_spa' => 'nullable|in:0,1',
            'free_transfer' => 'nullable|in:0,1',
            'sort_weight' => 'nullable|integer|min:-1000|max:1000',
            'price_segment' => 'nullable|in:econom,comfort,premium',
            'tests_included' => 'nullable|in:0,1',
            'doctor_exam_included' => 'nullable|in:0,1',
            'airport_distance_km' => 'nullable|numeric|min:0|max:9999',
            'child_min_age' => 'nullable|integer|min:0|max:18',
            'child_discount' => 'nullable|string|max:100',
            'doctor_name' => 'nullable|string|max:255',
'doctor_position' => 'nullable|string|max:255',
'doctor_description' => 'nullable|string|max:1000',
'doctor_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
'doctor_video_url' => 'nullable|url|max:255',
'consultant_button_url' => 'nullable|url|max:255',
        ];

        if ($this->isMethod('POST')) {
            $rules['slug'] = 'nullable|string|unique:services,slug|max:255';
        } else {
            $rules['slug'] = [
                'nullable',
                'string',
                'max:255',
                Rule::unique('services', 'slug')->ignore($this->route('service')),
            ];
        }

        return $rules;
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => trans('translate.Title is required'),
            'service_type_id.required' => trans('translate.Service type is required'),
            'service_type_id.exists' => trans('translate.Invalid service type'),
            'slug.unique' => trans('translate.Slug already exists'),
            'price_per_person.numeric' => trans('translate.Price must be a valid number'),
            'full_price.numeric' => trans('translate.Price must be a valid number'),
            'discount_price.numeric' => trans('translate.Price must be a valid number'),
            'email.email' => trans('translate.Invalid email format'),
            'video_url.url' => trans('translate.Invalid URL format'),
            'website.url' => trans('translate.Invalid URL format'),
            'included.array' => 'The included field must contain valid items.',
            'excluded.array' => 'The excluded field must contain valid items.',
            'included.*.string' => 'Each included item must be text.',
            'excluded.*.string' => 'Each excluded item must be text.',
            'included.*.max' => 'Each included item cannot exceed 1275 characters.',
            'excluded.*.max' => 'Each excluded item cannot exceed 1275 characters.',
        ];
    }
}
