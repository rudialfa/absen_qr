@props(['device'])
@if (! $device->is_active)<span class="ad-tag">Nonaktif</span>
@elseif ($device->isOnline())<span class="ad-tag ok">Online</span>
@elseif ($device->last_seen_at)<span class="ad-tag warn">Terakhir online {{ $device->last_seen_at->locale('id')->diffForHumans() }}</span>
@else<span class="ad-tag">Belum pernah terhubung</span>@endif
