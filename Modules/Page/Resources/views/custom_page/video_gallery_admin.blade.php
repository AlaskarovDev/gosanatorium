{{-- ============================================= --}}
{{-- VIDEO GALLERY MANAGEMENT --}}
{{-- ============================================= --}}
@if (admin_lang() == request()->get('lang_code'))
<div class="row mg-top-30">
    <div class="col-12">
        <h4 class="crancy-product-card__title" style="border-bottom: 1px solid #eee; padding-bottom: 15px;">
            <i class="fas fa-video"></i> Управление видеогалереей
        </h4>
        <p class="text-muted">Добавляйте видео ссылкой YouTube/Vimeo или загружайте видеофайл с компьютера (MP4, WEBM, MOV)</p>
    </div>
</div>

{{-- Add New Video - NO <form> tag! Uses div + JS to avoid parent form conflict --}}
<div class="row mg-top-20">
    <div class="col-12">
        <div class="card" style="border: 2px dashed #e0e0e0; border-radius: 12px;">
            <div class="card-body p-4">
                <h5 class="mb-3"><i class="fas fa-plus-circle text-primary"></i> Добавить новое видео</h5>

                {{-- Status message --}}
                <div id="videoFormAlert" style="display:none;" class="alert mb-3"></div>

                <div id="addVideoFields">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label fw-bold">Название видео</label>
                                <input type="text" id="videoTitle" class="form-control" placeholder="Например: Ванна минеральная">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label fw-bold">Ссылка на видео <small class="text-muted">(YouTube / Vimeo)</small></label>
                                <input type="url" id="videoUrl" class="form-control" placeholder="https://www.youtube.com/watch?v=...">
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-bold">или видеофайл <small class="text-muted">(MP4 / WEBM / MOV)</small></label>
                                <input type="file" id="videoFile" class="form-control" accept="video/mp4,video/webm,video/quicktime,.mp4,.webm,.mov,.m4v">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label fw-bold">Миниатюра <small class="text-muted">(необязательно — авто из YouTube или кадра видео)</small></label>
                                <input type="file" id="videoThumbnail" class="form-control" accept="image/*">
                            </div>
                        </div>
                    </div>
                    <div class="progress mb-3" id="videoUploadProgress" style="display:none; height: 22px;">
                        <div class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar" style="width: 0%">0%</div>
                    </div>
                    <button type="button" class="btn btn-primary" id="addVideoBtn" onclick="submitVideo()">
                        <i class="fas fa-plus"></i> Добавить видео
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Existing Videos List --}}
<div class="row mg-top-20" id="videoListSection">
    <div class="col-12">
        <div id="videoList">
            @if(isset($custom_page) && $custom_page->videos && $custom_page->videos->count() > 0)
                @foreach($custom_page->videos->sortBy('sort_order') as $video)
                <div class="card mb-3 video-item" data-id="{{ $video->id }}" style="border-radius: 10px; border: 1px solid #eee;">
                    <div class="card-body p-3">
                        <div class="row align-items-center">
                            <div class="col-auto">
                                <i class="fas fa-grip-vertical text-muted" style="cursor: grab; font-size: 18px;"></i>
                            </div>
                            <div class="col-auto">
                                <img src="{{ $video->thumbnail_url }}" alt="{{ $video->title }}"
                                     style="width: 100px; height: 65px; object-fit: cover; border-radius: 8px;">
                            </div>
                            <div class="col">
                                <strong>{{ $video->title ?: 'Без названия' }}</strong>
                                <br>
                                <small class="text-muted">
                                    @if($video->is_file)
                                    <i class="fas fa-file-video"></i>
                                    <a href="{{ $video->file_url }}" target="_blank">Видеофайл: {{ basename($video->video_url) }}</a>
                                    @else
                                    <i class="fas fa-link"></i>
                                    <a href="{{ $video->video_url }}" target="_blank">{{ Str::limit($video->video_url, 50) }}</a>
                                    @endif
                                </small>
                            </div>
                            <div class="col-auto">
                                <div class="form-check form-switch">
                                    <input class="form-check-input video-status-toggle" type="checkbox"
                                           data-id="{{ $video->id }}" {{ $video->status ? 'checked' : '' }}>
                                </div>
                            </div>
                            <div class="col-auto">
                                <button type="button" class="btn btn-sm btn-outline-danger delete-video-btn" data-id="{{ $video->id }}">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                @endforeach
            @else
                <div class="text-center text-muted py-4" id="noVideosMessage">
                    <i class="fas fa-film fa-3x mb-3" style="opacity: 0.3;"></i>
                    <p>Видео пока не добавлены</p>
                </div>
            @endif
        </div>
    </div>
</div>

{{-- Video JS --}}
<script>
    var videoStoreUrl = '{{ url("admin/custom-page-videos") }}';
    var videoPageId = '{{ $custom_page->id }}';
    var csrfToken = '{{ csrf_token() }}';

    function showVideoAlert(msg, type) {
        var el = document.getElementById('videoFormAlert');
        el.className = 'alert mb-3 alert-' + type;
        el.textContent = msg;
        el.style.display = 'block';
    }

    var VIDEO_CHUNK = 2 * 1024 * 1024; // 2 MB per request — stays under server upload limits

    function setVideoProgress(pct) {
        var wrap = document.getElementById('videoUploadProgress');
        var bar = wrap.querySelector('.progress-bar');
        wrap.style.display = pct === null ? 'none' : 'flex';
        if (pct !== null) { bar.style.width = pct + '%'; bar.textContent = pct + '%'; }
    }

    function randomUploadId() {
        var a = new Uint8Array(16);
        (window.crypto || window.msCrypto).getRandomValues(a);
        return Array.prototype.map.call(a, function(b) { return ('0' + b.toString(16)).slice(-2); }).join('');
    }

    // Upload the file in chunks; resolves with the stored path
    function uploadVideoFile(file) {
        var ext = (file.name.split('.').pop() || '').toLowerCase();
        var total = Math.max(1, Math.ceil(file.size / VIDEO_CHUNK));
        var uploadId = randomUploadId();
        var index = 0;
        function next() {
            var blob = file.slice(index * VIDEO_CHUNK, Math.min(file.size, (index + 1) * VIDEO_CHUNK));
            return fetch(videoStoreUrl + '/upload-chunk', {
                method: 'POST',
                body: blob,
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                    'Content-Type': 'application/octet-stream',
                    'X-Upload-Id': uploadId,
                    'X-Chunk-Index': String(index),
                    'X-Chunk-Total': String(total),
                    'X-File-Ext': ext
                }
            }).then(function(r) {
                return r.json().catch(function() { throw new Error('Server ' + r.status); });
            }).then(function(data) {
                if (!data.success) throw new Error(data.message || 'Ошибка загрузки');
                index++;
                setVideoProgress(Math.round(index / total * 100));
                if (data.done) return data.path;
                return next();
            });
        }
        setVideoProgress(0);
        return next();
    }

    // Take a frame of the local video as the thumbnail (when none is chosen)
    function videoFrameThumb(file) {
        return new Promise(function(resolve) {
            try {
                var v = document.createElement('video');
                var url = URL.createObjectURL(file);
                var done = function(blob) { URL.revokeObjectURL(url); resolve(blob); };
                v.muted = true; v.playsInline = true; v.preload = 'auto'; v.src = url;
                v.addEventListener('loadeddata', function() {
                    v.currentTime = Math.min(1, (v.duration || 2) / 2);
                });
                v.addEventListener('seeked', function() {
                    try {
                        var c = document.createElement('canvas');
                        var w = v.videoWidth || 640, h = v.videoHeight || 360, k = Math.min(1, 800 / Math.max(w, h));
                        c.width = Math.round(w * k); c.height = Math.round(h * k);
                        c.getContext('2d').drawImage(v, 0, 0, c.width, c.height);
                        c.toBlob(function(b) { done(b); }, 'image/jpeg', 0.85);
                    } catch (e) { done(null); }
                });
                v.addEventListener('error', function() { done(null); });
                setTimeout(function() { done(null); }, 15000);
            } catch (e) { resolve(null); }
        });
    }

    function submitVideo() {
        var btn = document.getElementById('addVideoBtn');
        var alertBox = document.getElementById('videoFormAlert');
        var videoUrl = document.getElementById('videoUrl').value.trim();
        var title = document.getElementById('videoTitle').value.trim();
        var thumbInput = document.getElementById('videoThumbnail');
        var fileInput = document.getElementById('videoFile');
        var file = fileInput.files.length > 0 ? fileInput.files[0] : null;

        // Validation
        if (!videoUrl && !file) {
            showVideoAlert('Введите ссылку на видео или выберите видеофайл', 'warning');
            document.getElementById('videoUrl').focus();
            return;
        }
        if (file && !/\.(mp4|webm|mov|m4v)$/i.test(file.name)) {
            showVideoAlert('Поддерживаются файлы MP4, WEBM, MOV', 'warning');
            return;
        }

        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> ' + (file ? 'Загрузка видео...' : 'Добавление...');
        alertBox.style.display = 'none';

        var thumbPromise = (file && thumbInput.files.length === 0) ? videoFrameThumb(file) : Promise.resolve(null);
        var filePromise = file ? uploadVideoFile(file) : Promise.resolve('');

        Promise.all([filePromise, thumbPromise])
        .then(function(res) {
            // Build FormData manually (no <form> tag needed)
            var formData = new FormData();
            formData.append('_token', csrfToken);
            formData.append('custom_page_id', videoPageId);
            formData.append('title', title);
            if (res[0]) {
                formData.append('video_file', res[0]);
            } else {
                formData.append('video_url', videoUrl);
            }
            if (thumbInput.files.length > 0) {
                formData.append('thumbnail', thumbInput.files[0]);
            } else if (res[1]) {
                formData.append('thumbnail', res[1], 'thumb.jpg');
            }
            return fetch(videoStoreUrl, {
                method: 'POST',
                body: formData,
                headers: { 'Accept': 'application/json' }
            });
        })
        .then(function(r) {
            if (!r.ok) {
                return r.text().then(function(text) {
                    throw new Error('Server ' + r.status + ': ' + text.substring(0, 200));
                });
            }
            return r.json();
        })
        .then(function(data) {
            if (data.success) {
                showVideoAlert('Видео успешно добавлено! Перезагрузка...', 'success');
                setTimeout(function() { location.reload(); }, 1000);
            } else {
                showVideoAlert(data.message || 'Ошибка при добавлении', 'danger');
            }
        })
        .catch(function(err) {
            showVideoAlert('Ошибка: ' + err.message, 'danger');
            console.error('Video add error:', err);
        })
        .finally(function() {
            setVideoProgress(null);
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-plus"></i> Добавить видео';
        });
    }

    // Delete Video
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('.delete-video-btn').forEach(function(btn) {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                if (!confirm('Удалить это видео?')) return;
                var videoId = this.getAttribute('data-id');
                var card = this.closest('.video-item');

                fetch(videoStoreUrl + '/' + videoId, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                        'Content-Type': 'application/json'
                    }
                })
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    if (data.success) { card.remove(); }
                })
                .catch(function(err) { alert('Ошибка: ' + err.message); });
            });
        });

        // Toggle Status
        document.querySelectorAll('.video-status-toggle').forEach(function(toggle) {
            toggle.addEventListener('change', function(e) {
                e.stopPropagation();
                var videoId = this.getAttribute('data-id');
                var status = this.checked ? 1 : 0;

                fetch(videoStoreUrl + '/' + videoId + '/status', {
                    method: 'PATCH',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ status: status })
                });
            });
        });
    });
</script>
@endif