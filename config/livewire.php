<?php

/*
 * Partial override merged over Livewire's own config.
 *
 * Livewire 4 defaults full-page components to the 'layouts::app' view, which this
 * starter kit doesn't have. The kit's layouts live in components/layouts, so the
 * settings pages (which declare no #[Layout]) failed with "No hint path defined for [layouts]".
 */
return [
    'component_layout' => 'components.layouts.app',
];
