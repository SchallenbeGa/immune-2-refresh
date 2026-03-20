<?php

namespace App\Services;

class FormBuilderService
{
    /**
     * Generate form fields HTML from model schema
     */
    public function generateFormFields($model, $entry = null)
    {
        $html = '';

        foreach ($model->fields ?? [] as $field) {
            $value = $entry ? ($entry->data[$field['name']] ?? '') : '';
            $required = $field['required'] ?? false;
            $label = $field['label'] ?? ucfirst($field['name']);

            $html .= '<div class="form-group">';
            $html .= "<label for=\"{$field['name']}\">{$label}";
            if ($required) {
                $html .= ' <span class="text-danger">*</span>';
            }
            $html .= '</label>';

            switch ($field['type']) {
                case 'text':
                case 'email':
                case 'url':
                case 'tel':
                    $html .= "<input type=\"{$field['type']}\" class=\"form-control\" id=\"{$field['name']}\" name=\"data[{$field['name']}]\" value=\"{$value}\" ".($required ? 'required' : '').'>';
                    break;

                case 'textarea':
                case 'richtext':
                    $html .= "<textarea class=\"form-control\" id=\"{$field['name']}\" name=\"data[{$field['name']}]\" rows=\"4\" ".($required ? 'required' : '').">{$value}</textarea>";
                    break;

                case 'number':
                    $min = $field['min'] ?? '';
                    $max = $field['max'] ?? '';
                    $html .= "<input type=\"number\" class=\"form-control\" id=\"{$field['name']}\" name=\"data[{$field['name']}]\" value=\"{$value}\" min=\"{$min}\" max=\"{$max}\" ".($required ? 'required' : '').'>';
                    break;

                case 'date':
                    $html .= "<input type=\"date\" class=\"form-control\" id=\"{$field['name']}\" name=\"data[{$field['name']}]\" value=\"{$value}\" ".($required ? 'required' : '').'>';
                    break;

                case 'datetime':
                    $html .= "<input type=\"datetime-local\" class=\"form-control\" id=\"{$field['name']}\" name=\"data[{$field['name']}]\" value=\"{$value}\" ".($required ? 'required' : '').'>';
                    break;

                case 'select':
                    $html .= "<select class=\"form-control\" id=\"{$field['name']}\" name=\"data[{$field['name']}]\" ".($required ? 'required' : '').'>';
                    $html .= '<option value="">-- Select --</option>';
                    foreach ($field['options'] ?? [] as $option) {
                        $selected = $value == $option ? 'selected' : '';
                        $html .= "<option value=\"{$option}\" {$selected}>{$option}</option>";
                    }
                    $html .= '</select>';
                    break;

                case 'checkbox':
                    $checked = $value ? 'checked' : '';
                    $html .= '<div class="custom-control custom-checkbox">';
                    $html .= "<input type=\"checkbox\" class=\"custom-control-input\" id=\"{$field['name']}\" name=\"data[{$field['name']}]\" value=\"1\" {$checked}>";
                    $html .= "<label class=\"custom-control-label\" for=\"{$field['name']}\">{$label}</label>";
                    $html .= '</div>';
                    break;

                case 'file':
                    $html .= "<input type=\"file\" class=\"form-control-file\" id=\"{$field['name']}\" name=\"data[{$field['name']}]\" ".($required ? 'required' : '').'>';
                    if ($value) {
                        $html .= "<small class=\"form-text text-muted\">Current: {$value}</small>";
                    }
                    break;

                case 'relationship':
                    // Handle relationship fields
                    $relationshipName = $field['relationship'] ?? null;
                    if ($relationshipName) {
                        $relationship = collect($model->getRelationships())
                            ->firstWhere('name', $relationshipName);

                        if ($relationship) {
                            $targetModel = \App\Domains\Platform\Models\CustomModel::find($relationship['target_model_id']);
                            if ($targetModel) {
                                $html .= "<select class=\"form-control\" id=\"{$field['name']}\" name=\"data[{$field['name']}]\" ".($required ? 'required' : '').'>';
                                $html .= '<option value="">-- Select --</option>';
                                foreach ($targetModel->entries as $relatedEntry) {
                                    $displayField = $targetModel->fields[0]['name'] ?? 'id';
                                    $displayValue = $relatedEntry->data[$displayField] ?? $relatedEntry->id;
                                    $selected = $value == $relatedEntry->id ? 'selected' : '';
                                    $html .= "<option value=\"{$relatedEntry->id}\" {$selected}>{$displayValue}</option>";
                                }
                                $html .= '</select>';
                            }
                        }
                    }
                    break;
            }

            if (! empty($field['help'])) {
                $html .= "<small class=\"form-text text-muted\">{$field['help']}</small>";
            }

            $html .= '</div>';
        }

        return $html;
    }

    /**
     * Validate form data against model schema
     */
    public function validateData($model, $data)
    {
        $rules = [];
        $messages = [];

        foreach ($model->fields ?? [] as $field) {
            $fieldRules = [];

            if (! empty($field['required'])) {
                $fieldRules[] = 'required';
            } else {
                $fieldRules[] = 'nullable';
            }

            // Type-based validation
            switch ($field['type']) {
                case 'email':
                    $fieldRules[] = 'email';
                    break;
                case 'url':
                    $fieldRules[] = 'url';
                    break;
                case 'number':
                    $fieldRules[] = 'numeric';
                    if (isset($field['min'])) {
                        $fieldRules[] = 'min:'.$field['min'];
                    }
                    if (isset($field['max'])) {
                        $fieldRules[] = 'max:'.$field['max'];
                    }
                    break;
                case 'date':
                    $fieldRules[] = 'date';
                    break;
                case 'datetime':
                    $fieldRules[] = 'date';
                    break;
            }

            // Custom rules from schema
            if (! empty($field['rules'])) {
                $fieldRules[] = $field['rules'];
            }

            $rules['data.'.$field['name']] = implode('|', $fieldRules);
        }

        return $rules;
    }
}
