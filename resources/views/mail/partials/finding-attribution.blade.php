@if ($finding['shared'])
    <span style="color:#6b7280; font-size:12px; font-style:italic; margin-left:6px;">{{ $finding['via'] !== null ? __('via :project', ['project' => $finding['via']]) : __('Shared finding') }}</span>
@endif
