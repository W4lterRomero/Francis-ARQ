<?php

namespace App\Livewire;

use App\Models\CadColorStandard;
use App\Services\ActivityLogger;
use App\Support\RgbHelper;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class CadStandardsPage extends Component
{
    public ?int $editingId = null;

    public string $name = '';

    public string $rgb_code = '';

    public string $hex_preview = '#27272a';

    public string $usage_notes = '';

    public string $applies_to = '';

    public function updatedRgbCode(): void
    {
        $cleaned = preg_replace('/\s+/', '', $this->rgb_code);
        if (preg_match('/^\d{1,3},\d{1,3},\d{1,3}$/', $cleaned)) {
            $this->hex_preview = RgbHelper::toHex($cleaned);
        } else {
            $this->hex_preview = '#27272a';
        }
    }

    public function save(ActivityLogger $logger): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'rgb_code' => ['required', 'string', 'max:30'],
            'usage_notes' => ['nullable', 'string'],
        ]);

        $cleanRgb = preg_replace('/\s+/', '', $this->rgb_code);
        $hex = RgbHelper::toHex($cleanRgb);
        $phases = array_values(array_filter(array_map('trim', explode(',', $this->applies_to))));

        if ($this->editingId) {
            $std = CadColorStandard::findOrFail($this->editingId);
            $old = $std->only(['name', 'rgb_code', 'hex_preview', 'usage_notes', 'applies_to_phases']);
            $std->update([
                'name' => trim($this->name),
                'rgb_code' => $cleanRgb,
                'hex_preview' => $hex,
                'usage_notes' => trim($this->usage_notes) ?: null,
                'applies_to_phases' => $phases,
            ]);
            $logger->log('updated', $std, "CAD {$std->name} ({$cleanRgb})", $old, $std->only(['name', 'rgb_code', 'hex_preview', 'usage_notes', 'applies_to_phases']), null, true);
            $this->dispatch('toast', message: 'Estándar CAD actualizado', type: 'success');
        } else {
            $std = CadColorStandard::create([
                'name' => trim($this->name),
                'rgb_code' => $cleanRgb,
                'hex_preview' => $hex,
                'usage_notes' => trim($this->usage_notes) ?: null,
                'applies_to_phases' => $phases,
                'sort_order' => (CadColorStandard::max('sort_order') ?? 0) + 1,
            ]);
            $logger->log('created', $std, "CAD {$std->name} ({$cleanRgb})", null, $std->toArray());
            $this->dispatch('toast', message: 'Estándar CAD creado', type: 'success');
        }

        $this->resetForm();
    }

    public function edit(int $id): void
    {
        $std = CadColorStandard::findOrFail($id);
        $this->editingId = $std->id;
        $this->name = $std->name;
        $this->rgb_code = $std->rgb_code;
        $this->hex_preview = $std->hex_preview;
        $this->usage_notes = (string) ($std->usage_notes ?? '');
        $this->applies_to = implode(', ', $std->applies_to_phases ?? []);
    }

    public function trash(int $id, ActivityLogger $logger): void
    {
        $std = CadColorStandard::findOrFail($id);
        $std->delete();
        $logger->log('trashed', $std, "CAD {$std->name} ({$std->rgb_code})", null, null, null, true);
        $this->dispatch('toast', message: 'Color enviado a papelera', type: 'info');
    }

    public function resetForm(): void
    {
        $this->reset(['editingId', 'name', 'rgb_code', 'usage_notes', 'applies_to']);
        $this->hex_preview = '#27272a';
    }

    public function render()
    {
        return view('livewire.cad-standards-page', [
            'standards' => CadColorStandard::orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }
}
