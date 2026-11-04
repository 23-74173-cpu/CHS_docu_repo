<?php

namespace Tests\Feature;

use Illuminate\View\ViewException;
use Tests\TestCase;

class UiPrimitivesTest extends TestCase
{
    public function test_button_defaults_to_a_non_submitting_native_control(): void
    {
        $this->blade('<x-ui.button>Open</x-ui.button>')
            ->assertSee('type="button"', false)->assertSee('Open')->assertDontSee('disabled', false);
    }

    public function test_button_preserves_submitter_attributes_and_existing_detail_hooks(): void
    {
        $this->blade('<x-ui.button type="submit" size="sm" variant="outline" name="decision" value="approve" class="custom-control" data-open-modal="example" aria-haspopup="dialog">Approve</x-ui.button>')
            ->assertSee('type="submit"', false)->assertSee('name="decision"', false)->assertSee('value="approve"', false)
            ->assertSee('btn-outline', false)->assertSee('btn-small', false)->assertSee('custom-control', false)
            ->assertSee('data-open-modal="example"', false)->assertSee('aria-haspopup="dialog"', false);
    }

    public function test_button_loading_and_disabled_states_remain_native_and_accessible(): void
    {
        $this->blade('<x-ui.button :loading="true">Saving</x-ui.button>')
            ->assertSee('disabled', false)->assertSee('aria-busy="true"', false)->assertSee('is-loading', false)->assertSee('Saving');
        $this->blade('<x-ui.button :disabled="true">Unavailable</x-ui.button>')->assertSee('disabled', false);
    }

    public function test_button_slot_and_attribute_values_are_escaped_by_blade(): void
    {
        $this->blade('<x-ui.button :title="$text">{{ $text }}</x-ui.button>', ['text' => '<script>unsafeControl()</script>'])
            ->assertSee('&lt;script&gt;unsafeControl()&lt;/script&gt;', false)->assertDontSee('<script>', false);
    }

    public function test_icon_button_keeps_one_accessible_name_and_passes_navigation_hooks(): void
    {
        $this->blade('<x-ui.icon-button icon="menu" label="Open navigation" id="sidebarToggle" aria-expanded="true" aria-controls="appSidebar" />')
            ->assertSee('type="button"', false)->assertSee('icon-btn', false)->assertSee('aria-label="Open navigation"', false)
            ->assertSee('id="sidebarToggle"', false)->assertSee('aria-controls="appSidebar"', false)
            ->assertSee('aria-expanded="true"', false)->assertSee('aria-hidden="true"', false);
    }

    public function test_icon_button_loading_state_disables_the_control_without_removing_its_label(): void
    {
        $this->blade('<x-ui.icon-button icon="refresh" label="Refresh location" :loading="true" />')
            ->assertSee('disabled', false)->assertSee('aria-busy="true"', false)->assertSee('aria-label="Refresh location"', false);
    }

    public function test_button_rejects_an_unknown_variant_instead_of_inventing_css_classes(): void
    {
        $this->expectException(ViewException::class);
        $this->expectExceptionMessage('Unsupported button variant');
        $this->blade('<x-ui.button variant="unconfigured">Open</x-ui.button>');
    }

    public function test_icon_button_requires_a_non_empty_accessible_label(): void
    {
        $this->expectException(ViewException::class);
        $this->expectExceptionMessage('Icon buttons require an icon and accessible label');
        $this->blade('<x-ui.icon-button icon="menu" label="" />');
    }
}
