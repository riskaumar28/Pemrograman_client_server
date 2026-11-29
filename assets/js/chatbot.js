document.addEventListener("DOMContentLoaded", function () {
    const form = document.getElementById("chat-form");
    const input = document.getElementById("chat-input");
    const messages = document.getElementById("chat-messages");
    const sendButton = document.getElementById("chat-send");
    const csrfToken = document.getElementById("csrf-token").value;

    function addMessage(text, role, pending) {
        const row = document.createElement("div");
        row.className = "chat-message " + role + "-message";

        const bubble = document.createElement("div");
        bubble.className = "message-bubble";
        bubble.textContent = text;

        if (pending) {
            bubble.classList.add("message-pending");
        }

        row.appendChild(bubble);
        messages.appendChild(row);
        messages.scrollTop = messages.scrollHeight;
        return row;
    }

    form.addEventListener("submit", async function (event) {
        event.preventDefault();
        const message = input.value.trim();

        if (!message || sendButton.disabled) {
            return;
        }

        addMessage(message, "user", false);
        input.value = "";
        input.style.height = "";
        sendButton.disabled = true;
        sendButton.textContent = "Menjawab...";
        const pending = addMessage("StudyMate sedang menyiapkan jawaban...", "assistant", true);

        try {
            const response = await fetch("chat_api.php", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({
                    message: message,
                    csrf_token: csrfToken
                })
            });
            const result = await response.json();
            pending.remove();

            if (!response.ok || !result.ok) {
                addMessage(result.error || "Pesan belum dapat diproses.", "assistant", false);
                return;
            }

            addMessage(result.reply, "assistant", false);
        } catch (error) {
            pending.remove();
            addMessage(
                "Tidak dapat menghubungi chatbot. Periksa koneksi lalu coba lagi.",
                "assistant",
                false
            );
        } finally {
            sendButton.disabled = false;
            sendButton.textContent = "Kirim";
            input.focus();
        }
    });

    input.addEventListener("input", function () {
        input.style.height = "auto";
        input.style.height = Math.min(input.scrollHeight, 140) + "px";
    });

    input.addEventListener("keydown", function (event) {
        if (event.key === "Enter" && !event.shiftKey) {
            event.preventDefault();
            form.requestSubmit();
        }
    });

    messages.scrollTop = messages.scrollHeight;
});
