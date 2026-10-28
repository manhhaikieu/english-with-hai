# EnglishWithHai AI API contract v1

Tài liệu này là contract dùng chung giữa Yii2 (`english-with-hai`) và FastAPI (`english-with-hai-ai`) cho các chức năng luyện bốn kỹ năng.

## Transport và xác thực

- Base URL local mặc định: `http://127.0.0.1:8091`.
- Tất cả endpoint nghiệp vụ dùng prefix `/api/v1`.
- Yii2 gửi `Authorization: Bearer <internal-key>`.
- Yii2 gửi `X-Request-ID` theo UUID v4 cho mỗi request.
- Request/response dùng UTF-8 JSON.
- Gemini API key không được gửi sang Yii2 hoặc trình duyệt.

## Success envelope

Mọi endpoint mới từ Ngày 1 trở đi trả response:

```json
{
  "success": true,
  "data": {},
  "metadata": {
    "request_id": "93d4cb7f-f43d-4a54-bec8-c8d8c65f2341",
    "provider": "gemini",
    "model": "configured-by-ai-backend",
    "prompt_version": "reading-generate-v1",
    "latency_ms": 850,
    "input_tokens": 420,
    "output_tokens": 180,
    "thinking_tokens": 24,
    "cached_tokens": 0,
    "total_tokens": 624
  },
  "error": null
}
```

`provider`, `model`, `prompt_version`, `latency_ms` và các trường token được phép là `null` đối với endpoint không gọi AI hoặc provider không trả usage. Token lấy từ Gemini `usageMetadata`, không ước lượng từ độ dài chuỗi.

Yii2 có thể gửi `X-AI-Model` trên request nội bộ. FastAPI chỉ chấp nhận model nằm trong allowlist `AI_GEMINI_ALLOWED_MODELS` hoặc `AI_GEMINI_TTS_ALLOWED_MODELS`; tên ngoài allowlist bị từ chối. `GET /api/v1/system/capabilities` trả model mặc định và hai allowlist để Admin tạo dropdown an toàn.

## Error envelope

```json
{
  "success": false,
  "data": null,
  "metadata": {
    "request_id": "93d4cb7f-f43d-4a54-bec8-c8d8c65f2341",
    "provider": null,
    "model": null,
    "prompt_version": null,
    "latency_ms": 15
  },
  "error": {
    "code": "provider_unavailable",
    "message": "The AI provider is temporarily unavailable.",
    "retryable": true,
    "details": null
  }
}
```

FastAPI không trả raw exception, API key hoặc nội dung lỗi nhạy cảm của provider.

## HTTP status

| Status | Ý nghĩa |
| --- | --- |
| `200` | Thành công |
| `400` | Request không hợp lệ về nghiệp vụ |
| `401` | Thiếu/sai internal key |
| `404` | Không tìm thấy resource |
| `422` | Payload không đúng schema |
| `429` | Vượt rate limit |
| `502` | Provider AI lỗi hoặc trả dữ liệu không hợp lệ |
| `503` | Dịch vụ tạm thời chưa sẵn sàng |
| `504` | Provider timeout |

Yii2 chỉ retry `429`, `500`, `502`, `503`, `504` hoặc lỗi kết nối, tối đa theo cấu hình `AI_API_MAX_ATTEMPTS`.

## Contract nền tảng

### `GET /api/v1/system/capabilities`

Cho phép Yii2 kiểm tra version và danh sách kỹ năng mà backend hỗ trợ. Endpoint yêu cầu internal key và dùng success envelope.

### Activity generation

Các endpoint:

- `POST /api/v1/reading/generate`
- `POST /api/v1/listening/generate`
- `POST /api/v1/writing/generate`
- `POST /api/v1/speaking/generate`
- `POST /api/v1/vocabulary/suggest`

`POST /api/v1/vocabulary/suggest` nhận thông tin khóa học, chủ đề, cấp độ, số lượng và
`candidate_pool` do Yii tổng hợp từ kho tần suất cùng Datamuse. Gemini chỉ được xếp hạng các từ
trong pool, không được tự tạo từ mới. Response trả `suggestions` gồm `word`, `definition_vi` và
`reason`; Yii tiếp tục đối chiếu từ với pool trước khi cho admin duyệt và lưu.

Dùng schema [activity-generation-request.schema.json](schemas/activity-generation-request.schema.json). Response dùng success envelope; `data` chứa activity đã chuẩn hóa để Yii2 lưu vào `skill_activity`.

### Activity evaluation

`POST /api/v1/reading/evaluate` dùng schema [activity-evaluation-request.schema.json](schemas/activity-evaluation-request.schema.json). Yii2 gửi `passage` và danh sách `questions` lấy trực tiếp từ activity phía server. FastAPI chấm trắc nghiệm theo đáp án xác định, trả điểm cùng giải thích từng câu và không gọi Gemini nên không tiêu tốn quota. Nếu FastAPI gián đoạn, Yii2 dùng cùng thuật toán deterministic tại local và vẫn lưu attempt/progress bình thường.

Listening quiz/dictation được chấm deterministic tại Yii2. Writing dùng contract riêng hiện có. Speaking dùng hai contract transcript/evaluation mô tả bên dưới; không ép các payload này vào schema Reading chung.

### Listening speech

`POST /api/v1/listening/speech` nhận `transcript`, `language`, `speech_rate` và `request_id`. FastAPI gọi Gemini TTS rồi trả `audio_base64`, `mime_type`, `voice` cùng metadata `provider` và `model`.

Yii2 không chuyển base64 xuống trình duyệt. Yii2 giải mã và lưu file trong private runtime, ghi metadata vào `speech_audio_cache`, sau đó trả URL `/practice/audio`. Action audio kiểm tra enrollment/activity trước khi stream file ở chế độ inline và hỗ trợ HTTP Range. Khóa cache là SHA-256 của transcript, voice, speech rate và model nên cùng một cấu hình chỉ gọi Gemini một lần.

### Speaking transcription và evaluation

`POST /api/v1/speaking/transcribe` dùng schema [speaking-transcription-request.schema.json](schemas/speaking-transcription-request.schema.json). Yii2 xác thực enrollment/activity, consent, MIME, dung lượng tối đa 5 MB và thời lượng tối đa 120 giây trước khi mã hóa base64. FastAPI gửi audio inline tới Gemini và trả transcript trong success envelope. Audio upload tạm không được lưu sau request.

`POST /api/v1/speaking/evaluate` dùng schema [speaking-evaluation-request.schema.json](schemas/speaking-evaluation-request.schema.json). Gemini chỉ chấm content 40 điểm, grammar 25 điểm và vocabulary 20 điểm từ transcript đã được người học xác nhận. FastAPI tính `fluency_proxy` tối đa 15 điểm bằng rule deterministic từ số từ, thời lượng, WPM và từ đệm; không tuyên bố chấm accent, âm vị hoặc chất lượng phát âm chính xác.

Nếu provider không khả dụng, Yii2 vẫn lưu transcript dưới dạng attempt chưa hoàn tất (`score` và `completed_at` là `null`) và không làm mất lịch sử. Audio chỉ được copy vào private storage cùng metadata `speaking_audio` khi người học bật tùy chọn lưu; endpoint phát lại luôn kiểm tra ownership và enrollment.

## Quy ước activity

- `skill`: `reading`, `listening`, `writing`, `speaking`.
- `level`: `A1`, `A2`, `B1`, `B2`, `C1`.
- `activity_type`: snake_case, tối đa 32 ký tự.
- `topic`: tối đa 100 ký tự.
- Nội dung do AI sinh phải được validate trước khi trả về Yii2.
- Đáp án đúng/transcript/reference answer được lưu ở server, không đưa vào payload frontend trước khi nộp bài.
- Mỗi câu hỏi Reading do Gemini sinh có `explanation`; dữ liệu này chỉ hiển thị sau khi người học nộp bài.

## Tương thích Writing hiện tại

`POST /api/v1/writing/evaluate` tiếp tục trả response trực tiếp theo schema Writing cũ để tương thích với `WritingEvaluationService`; các endpoint hint, generation, Listening và Speaking dùng envelope chung.

## JSON Schema

- [api-response.schema.json](schemas/api-response.schema.json)
- [activity-generation-request.schema.json](schemas/activity-generation-request.schema.json)
- [activity-evaluation-request.schema.json](schemas/activity-evaluation-request.schema.json)
- [speaking-transcription-request.schema.json](schemas/speaking-transcription-request.schema.json)
- [speaking-evaluation-request.schema.json](schemas/speaking-evaluation-request.schema.json)
