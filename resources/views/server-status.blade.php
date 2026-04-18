{{-- ═══════════════════════════════════════════════════════════════════
     CATALYST SERVER STATUS WIDGET
     Uses CSS custom properties so it adapts to any Paymenter theme,
     including the Catalyst Obsidian theme.
     ═══════════════════════════════════════════════════════════════════ --}}
<div>
    @if($error)
        <div style="background: hsl(var(--color-error) / 0.1); border: 1px solid hsl(var(--color-error) / 0.2); border-radius: 10px; padding: 16px; margin-bottom: 16px;">
            <p style="margin: 0; color: hsl(var(--color-error)); font-size: 0.875rem;">⚠️ {{ $error }}</p>
        </div>
    @endif

    @if($server)
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 12px; margin-bottom: 16px;">
            {{-- Status --}}
            <div style="background: hsl(var(--color-surface2) / 0.5); border: 1px solid hsl(var(--color-neutral) / 0.5); border-radius: 12px; padding: 16px; text-align: center;">
                <div style="font-size: 0.7rem; color: hsl(var(--color-muted)); text-transform: uppercase; letter-spacing: 0.05em; font-weight: 600;">Status</div>
                <div style="margin-top: 8px;">
                    @php
                        $statusColors = [
                            'running' => 'var(--color-success)',
                            'stopped' => 'var(--color-inactive)',
                            'installing' => 'var(--color-warning)',
                            'starting' => 'var(--color-warning)',
                            'stopping' => 'var(--color-warning)',
                            'crashed' => 'var(--color-error)',
                            'suspended' => 'var(--color-error)',
                            'transferring' => 'var(--color-info)',
                        ];
                        $statusBg = [
                            'running' => 'var(--color-success)',
                            'stopped' => 'var(--color-inactive)',
                            'installing' => 'var(--color-warning)',
                            'starting' => 'var(--color-warning)',
                            'stopping' => 'var(--color-warning)',
                            'crashed' => 'var(--color-error)',
                            'suspended' => 'var(--color-error)',
                            'transferring' => 'var(--color-info)',
                        ];
                        $sc = $statusColors[$server['status'] ?? ''] ?? 'var(--color-inactive)';
                        $sb = $statusBg[$server['status'] ?? ''] ?? 'var(--color-inactive)';
                    @endphp
                    <span style="display:inline-block;width:10px;height:10px;background:{{ $sb }};border-radius:50%;margin-right:6px;box-shadow:0 0 6px {{ $sb }};"></span>
                    <span style="font-weight:700;font-size:0.95rem;text-transform:capitalize;color:hsl(var(--color-base));">{{ $server['status'] ?? 'Unknown' }}</span>
                </div>
            </div>

            {{-- CPU --}}
            <div style="background: hsl(var(--color-surface2) / 0.5); border: 1px solid hsl(var(--color-neutral) / 0.5); border-radius: 12px; padding: 16px; text-align: center;">
                <div style="font-size: 0.7rem; color: hsl(var(--color-muted)); text-transform: uppercase; letter-spacing: 0.05em; font-weight: 600;">CPU</div>
                <div style="font-size: 1.5rem; font-weight: 800; margin-top: 8px; color: hsl(var(--color-base)); font-family: 'DM Sans', system-ui, sans-serif;">{{ number_format($server['cpuPercent'] ?? 0, 1) }}%</div>
                <div style="height:4px;background:hsl(var(--color-neutral) / 0.5);border-radius:2px;margin-top:8px;overflow:hidden;">
                    @php $cpuPct = $server['cpuPercent'] ?? 0; @endphp
                    <div style="height:100%;width:{{min($cpuPct,100)}}%;background:{{$cpuPct > 80 ? 'var(--color-error)' : 'var(--color-primary)' }};border-radius:2px;transition:width .3s;"></div>
                </div>
            </div>

            {{-- Memory --}}
            <div style="background: hsl(var(--color-surface2) / 0.5); border: 1px solid hsl(var(--color-neutral) / 0.5); border-radius: 12px; padding: 16px; text-align: center;">
                <div style="font-size: 0.7rem; color: hsl(var(--color-muted)); text-transform: uppercase; letter-spacing: 0.05em; font-weight: 600;">Memory</div>
                <div style="font-size: 1.5rem; font-weight: 800; margin-top: 8px; color: hsl(var(--color-base)); font-family: 'DM Sans', system-ui, sans-serif;">{{ number_format(($server['memoryUsageMb']??0)/1024, 1) }} <span style="font-size: 0.75rem; font-weight: 500;">GB</span></div>
                <div style="font-size: 0.75rem; color: hsl(var(--color-muted));">of {{ number_format(($server['allocatedMemoryMb']??0)/1024, 1) }} GB</div>
                <div style="height:4px;background:hsl(var(--color-neutral) / 0.5);border-radius:2px;margin-top:8px;overflow:hidden;">
                    @php $mp = $server['allocatedMemoryMb'] > 0 ? (($server['memoryUsageMb']??0)/$server['allocatedMemoryMb']*100) : 0; @endphp
                    <div style="height:100%;width:{{min($mp,100)}}%;background:{{$mp > 85 ? 'var(--color-error)' : 'var(--color-primary)' }};border-radius:2px;transition:width .3s;"></div>
                </div>
            </div>

            {{-- Disk --}}
            <div style="background: hsl(var(--color-surface2) / 0.5); border: 1px solid hsl(var(--color-neutral) / 0.5); border-radius: 12px; padding: 16px; text-align: center;">
                <div style="font-size: 0.7rem; color: hsl(var(--color-muted)); text-transform: uppercase; letter-spacing: 0.05em; font-weight: 600;">Disk</div>
                <div style="font-size: 1.5rem; font-weight: 800; margin-top: 8px; color: hsl(var(--color-base)); font-family: 'DM Sans', system-ui, sans-serif;">{{ number_format(($server['diskUsageMb']??0)/1024, 1) }} <span style="font-size: 0.75rem; font-weight: 500;">GB</span></div>
                <div style="font-size: 0.75rem; color: hsl(var(--color-muted));">of {{ number_format(($server['allocatedDiskMb']??0)/1024, 1) }} GB</div>
                <div style="height:4px;background:hsl(var(--color-neutral) / 0.5);border-radius:2px;margin-top:8px;overflow:hidden;">
                    @php $dp = $server['allocatedDiskMb'] > 0 ? (($server['diskUsageMb']??0)/$server['allocatedDiskMb']*100) : 0; @endphp
                    <div style="height:100%;width:{{min($dp,100)}}%;background:{{$dp > 90 ? 'var(--color-error)' : 'var(--color-primary)' }};border-radius:2px;transition:width .3s;"></div>
                </div>
            </div>
        </div>

        {{-- Connection Info --}}
        @if($server['connection'] ?? null)
            <div style="background: hsl(var(--color-surface2) / 0.5); border: 1px solid hsl(var(--color-neutral) / 0.5); border-radius: 10px; padding: 12px 16px; font-size: 0.8rem; margin-bottom: 12px;">
                <div style="font-weight: 700; margin-bottom: 4px; color: hsl(var(--color-base)); font-family: 'DM Sans', system-ui, sans-serif;">Connection Details</div>
                @if(($server['connection']['host']??null) && ($server['primaryPort']??null))
                    <code style="background: hsl(var(--color-card)); padding: 4px 10px; border-radius: 6px; border: 1px solid hsl(var(--color-neutral) / 0.5); font-family: 'JetBrains Mono', monospace; font-size: 0.8rem;">
                        {{ $server['connection']['host'] }}:{{ $server['primaryPort'] }}
                    </code>
                @endif
            </div>
        @endif

        @endif
    @else
        <div style="text-align:center;padding:32px;color:hsl(var(--color-muted));">
            <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="margin:0 auto 12px;display:block;opacity:0.4;">
                <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
            </svg>
            <p style="font-size:0.9rem;">Server is being provisioned. This may take a moment.</p>
        </div>
    @endif
</div>
