# EnglishWithHai AI API contract v1

Tài liệu này là contract dùng chung giữa Yii2 (`english-with-hai`) và FastAPI (`english-with-hai-ai`) cho các chức năng luyện bốn kỹ năng.

## Transport và xác thực

- Base URL local mặc định: `http://127.0.0.1:8090`.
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
    "latency_ms": 850
  },
  "error": null
}
```

`provider`, `model`, `prompt_version` và `latency_ms` được phép là `null` đối với endpoint không gọi AI.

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

Dùng schema [activity-generation-request.schema.json](schemas/activity-generation-request.schema.json). Response dùng success envelope; `data` chứa activity đã chuẩn hóa để Yii2 lưu vào `skill_activity`.

### Activity evaluation

Các endpoint:

- `POST /api/v1/reading/evaluate`
- `POST /api/v1/listening/evaluate`
- `POST /api/v1/writing/evaluate`
- `POST /api/v1/speaking/evaluate`

Payload mở rộng theo từng kỹ năng nhưng phải có `request_id`, `activity_id`, `skill`, `answer` và `locale` như schema [activity-evaluation-request.schema.json](schemas/activity-evaluation-request.schema.json).

Với Reading, Yii2 gửi thêm `passage` và danh sách `questions` lấy trực tiếp từ activity phía server. FastAPI chấm trắc nghiệm theo đáp án xác định, trả điểm cùng giải thích từng câu và không gọi Gemini nên không tiêu tốn quota. Nếu FastAPI gián đoạn, Yii2 dùng cùng thuật toán deterministic tại local và vẫn lưu attempt/progress bình thường.

### Listening speech

`POST /api/v1/listening/speech` nhận `transcript`, `language`, `speech_rate` và `request_id`. FastAPI gọi Gemini TTS rồi trả `audio_base64`, `mime_type`, `voice` cùng metadata `provider` và `model`.

Yii2 không chuyển base64 xuống trình duyệt. Yii2 giải mã và lưu file trong private runtime, ghi metadata vào `speech_audio_cache`, sau đó trả URL `/practice/audio`. Action audio kiểm tra enrollment/activity trước khi stream file ở chế độ inline và hỗ trợ HTTP Range. Khóa cache là SHA-256 của transcript, voice, speech rate và model nên cùng một cấu hình chỉ gọi Gemini một lần.

## Quy ước activity

- `skill`: `reading`, `listening`, `writing`, `speaking`.
- `level`: `A1`, `A2`, `B1`, `B2`, `C1`.
- `activity_type`: snake_case, tối đa 32 ký tự.
- `topic`: tối đa 100 ký tự.
- Nội dung do AI sinh phải được validate trước khi trả về Yii2.
- Đáp án đúng/transcript/reference answer được lưu ở server, không đưa vào payload frontend trước khi nộp bài.
- Mỗi câu hỏi Reading do Gemini sinh có `explanation`; dữ liệu này chỉ hiển thị sau khi người học nộp bài.

## Tương thích Writing hiện tại

`POST /api/v1/writing/evaluate` hiện vẫn trả response trực tiếp theo schema Writing cũ để không làm gián đoạn tính năng đang chạy. Endpoint này sẽ được chuyển sang envelope chung trong Ngày 4; Yii2 và FastAPI phải được cập nhật trong cùng một thay đổi.

## JSON Schema

- [api-response.schema.json](schemas/api-response.schema.json)
- [activity-generation-request.schema.json](schemas/activity-generation-request.schema.json)
- [activity-evaluation-request.schema.json](schemas/activity-evaluation-request.schema.json)
