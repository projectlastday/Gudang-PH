<div id="ai-chat-root" class="ai-chat hidden" aria-hidden="true" hidden>
    <button type="button" id="ai-chat-backdrop" class="ai-chat__backdrop" aria-label="Tutup chat AI"></button>

    <aside class="ai-chat__drawer" aria-label="Chat AI Inventaris">
        <div class="ai-chat__header">
            <div>
                <h2 class="ai-chat__title">AI Inventaris</h2>
                <p class="ai-chat__subtitle">Tanya stok barang atau kategori.</p>
            </div>
            <button type="button" id="ai-chat-close" class="ai-chat__close" aria-label="Tutup chat AI">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-5 w-5" aria-hidden="true">
                    <path d="M6 6l12 12"></path>
                    <path d="M18 6L6 18"></path>
                </svg>
            </button>
        </div>

        <div id="ai-chat-messages" class="ai-chat__messages">
            <div class="ai-chat__message ai-chat__message--ai">
                <div class="ai-chat__bubble ai-chat__bubble--ai">
                    Halo. Saya bisa bantu pertanyaan inventaris tentang stok barang dan kategori.
                </div>
            </div>
        </div>

        <form id="ai-chat-form" class="ai-chat__composer">
            <div class="ai-chat__input-wrap">
                <textarea id="ai-chat-input" class="ai-chat__input" rows="2" placeholder="Tulis pertanyaan inventaris..."></textarea>
            </div>
            <div class="ai-chat__actions">
                <span id="ai-chat-status" class="ai-chat__status">Gemini 2.5 Flash</span>
                <button type="submit" id="ai-chat-send" class="ai-chat__send">Kirim</button>
            </div>
        </form>
    </aside>
</div>
