<?php

namespace App\Http\Requests;

use App\Models\WebsiteAsset;
use Illuminate\Validation\Rule;

class SaveWebsiteContentRequest extends StaffFormRequest
{
    public const IMAGES = ['logo' => 'brand.logo', 'destination_0' => 'destinations.0.image', 'destination_1' => 'destinations.1.image', 'destination_2' => 'destinations.2.image', 'home_story' => 'home.story.image', 'about_story' => 'about.image'];

    protected function permission(): string
    {
        return 'settings';
    }

    public function rules(): array
    {
        $rules = $this->contentRules(config('website'));
        $images = array_merge(collect(config('homepage.banner_defaults'))->pluck('image')->all(), WebsiteAsset::all()->map->publicUrl()->all());
        foreach (self::IMAGES as $key => $path) {
            $rules['content.'.$path] = [$key === 'logo' ? 'nullable' : 'required', 'string', Rule::in($key === 'logo' ? [...$images, ''] : $images)];
            $rules['uploads.'.$key] = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', $key === 'logo' ? 'dimensions:min_width=32,min_height=32,max_width=4000,max_height=4000' : 'dimensions:min_width=800,min_height=400,max_width=10000,max_height=10000'];
        }
        $rules['uploads'] = ['sometimes', 'array:'.implode(',', array_keys(self::IMAGES))];
        $rules['content.contact.email'] = ['required', 'email', 'max:150'];
        $rules['content.contact.phone_link'] = ['required', 'regex:/^\+?[0-9]{7,20}$/'];
        $rules['content.contact.whatsapp'] = ['required', 'regex:/^[0-9]{7,20}$/'];
        foreach (['brand.name' => 80, 'brand.tagline' => 120, 'hero.line1' => 80, 'hero.line2' => 80, 'hero.description' => 500, 'hero.primary_label' => 60, 'hero.secondary_label' => 80] as $key => $max) {
            $rules['content.'.$key] = ['required', 'string', 'max:'.$max];
        }
        foreach (array_keys(config('website.navigation')) as $key) {
            $rules['content.navigation.'.$key] = ['required', 'string', 'max:40'];
        }

        return $rules;
    }

    private function contentRules(array $defaults, string $prefix = 'content'): array
    {
        $rules = [$prefix => ['required', 'array:'.implode(',', array_keys($defaults)), 'size:'.count($defaults)]];
        foreach ($defaults as $key => $value) {
            $path = $prefix.'.'.$key;
            if (is_array($value)) {
                $rules = array_merge($rules, $this->contentRules($value, $path));
            } elseif (is_bool($value)) {
                $rules[$path] = ['required', 'boolean'];
            } else {
                $max = preg_match('/body|description|intro|text|note/', $path) ? 5000 : 600;
                $rules[$path] = ['required', 'string', 'max:'.$max];
            }
        }

        return $rules;
    }
}
