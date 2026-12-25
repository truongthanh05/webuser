<section class="power-guide" aria-labelledby="power-title">
    <h2 id="power-title">So sánh 9 hướng sức mạnh</h2>
    <p class="power-spec">Hướng cấp 10 <span>·</span> Chiêu cấp 7 <span>·</span> Nội tại tối đa <span>·</span> Set đủ 5 món</p>
    <p>Dấu <strong>+</strong> là phần tăng so với chiêu gốc. Ví dụ, <strong>+700%</strong> nghĩa là đòn đánh mạnh gấp <strong>8 lần</strong>. Đẻ trứng tính theo sức đánh của chủ, còn Tự phát nổ tính theo HP tối đa.</p>
    <nav aria-label="Chọn hành tinh" class="power-nav">
        @foreach($paths as $key => $planet)
            <a class="path-{{ $key }}" href="#huong-{{ $key }}">{{ $planet['name'] }}</a>
        @endforeach
    </nav>
    <p class="power-note">Nhấn vào từng chiêu để xem cách đạt mức sát thương bên cạnh.</p>
    @foreach($paths as $key => $planet)
        <section class="planet-path path-{{ $key }}" id="huong-{{ $key }}" aria-labelledby="planet-{{ $key }}">
            <h3 id="planet-{{ $key }}">{{ $planet['name'] }}</h3>
            <p>{{ $planet['intro'] }}</p>
            @foreach($planet['skills'] as $skill)
                <details class="power-skill">
                    <summary>
                        <img src="{{ asset('images/game/'.$skill['icon'].'.png') }}" alt="" width="48" height="48">
                        <span class="power-name"><small>{{ $skill['path'] }} · {{ $skill['master'] }}</small><strong>{{ $skill['name'] }}</strong></span>
                        <span class="power-total"><strong>{{ $skill['total'] }}</strong><small>{{ $skill['basis'] }}</small></span>
                        <x-icon name="chevron"/>
                    </summary>
                    <div class="power-detail">
                        <p>{{ $skill['tip'] }}</p>
                        <dl>
                            <dt>Hướng cấp 10</dt><dd>{{ $skill['level'] }}</dd>
                            <dt>Nội tại</dt><dd>{{ $skill['passive'] }}</dd>
                            <dt>Set kích hoạt</dt><dd>{{ $skill['set'] }}</dd>
                        </dl>
                    </div>
                </details>
            @endforeach
        </section>
    @endforeach
    <p class="power-note">Các mức đã làm tròn, chưa tính chí mạng, giáp, hiệu ứng bên ngoài và giới hạn sát thương riêng của boss.</p>
</section>
