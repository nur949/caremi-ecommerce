<ol class="timeline">
  @forelse ($timeline as $e)
    <li>
      <span class="tl-ico {{ $e['tone'] }}">{!! icon($e['icon']) !!}</span>
      <span class="tl-text"><strong>{{ $e['text'] }}</strong><span>{{ $e['at']->timezone('Asia/Dhaka')->format('M j, Y, h:i A') }}</span></span>
      <span class="tag {{ $e['tone'] }}">{{ $e['tag'] }}</span>
    </li>
  @empty
    <li class="dempty">No activity yet.</li>
  @endforelse
</ol>
