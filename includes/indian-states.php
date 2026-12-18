<?php
/** Indian states and union territories used by customer address forms. */
if (!function_exists('rk_indian_state_options')) {
    function rk_indian_state_options($selected = '', $placeholder = 'Select a state') {
        $states = [
            'Andhra Pradesh', 'Arunachal Pradesh', 'Assam', 'Bihar', 'Chhattisgarh',
            'Goa', 'Gujarat', 'Haryana', 'Himachal Pradesh', 'Jharkhand', 'Karnataka',
            'Kerala', 'Madhya Pradesh', 'Maharashtra', 'Manipur', 'Meghalaya', 'Mizoram',
            'Nagaland', 'Odisha', 'Punjab', 'Rajasthan', 'Sikkim', 'Tamil Nadu',
            'Telangana', 'Tripura', 'Uttar Pradesh', 'Uttarakhand', 'West Bengal',
            'Andaman and Nicobar Islands', 'Chandigarh',
            'Dadra and Nagar Haveli and Daman and Diu', 'Delhi', 'Jammu and Kashmir',
            'Ladakh', 'Lakshadweep', 'Puducherry'
        ];
        $selected = trim((string)$selected);
        $selected_canonical = '';
        foreach ($states as $state) {
            if (strcasecmp($selected, $state) === 0) {
                $selected_canonical = $state;
                break;
            }
        }

        $options = '<option value="" disabled' . ($selected === '' ? ' selected' : '') . '>'
            . htmlspecialchars($placeholder, ENT_QUOTES, 'UTF-8') . '</option>';

        // Keep older saved spellings/values visible and selectable until the
        // customer chooses one of the standard state names.
        if ($selected !== '' && $selected_canonical === '') {
            $escaped = htmlspecialchars($selected, ENT_QUOTES, 'UTF-8');
            $options .= '<option value="' . $escaped . '" selected>' . $escaped . '</option>';
        }

        foreach ($states as $state) {
            $escaped = htmlspecialchars($state, ENT_QUOTES, 'UTF-8');
            $is_selected = ($selected_canonical === $state);
            $options .= '<option value="' . $escaped . '"' . ($is_selected ? ' selected' : '') . '>' . $escaped . '</option>';
        }
        return $options;
    }
}
