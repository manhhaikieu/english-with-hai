# Kế hoạch triển khai luyện tập 4 kỹ năng

> Dự án: EnglishWithHai
>
> Ngày lập kế hoạch: 22/10/2026
>
> Trạng thái: Đang triển khai — Ngày 1 và Ngày 2 hoàn thành ngày 23/10/2026

## 1. Mục tiêu

Xây dựng bản beta luyện tập đầy đủ bốn kỹ năng tiếng Anh trong một tuần:

- Reading: đọc đoạn văn, trả lời câu hỏi, học từ vựng và xem giải thích.
- Listening: nghe hội thoại/đoạn văn, làm bài hiểu nội dung và chép chính tả.
- Writing: luyện viết câu và đoạn văn, nhận chấm điểm cùng góp ý từ AI.
- Speaking: ghi âm, chuyển giọng nói thành văn bản và nhận góp ý về nội dung, ngữ pháp, từ vựng, độ trôi chảy.
- Dùng chung tiến độ, lịch sử làm bài, lỗi thường gặp và bài ôn tập cá nhân hóa.

Mục tiêu của tuần đầu là một bản beta dùng tốt trên local, có luồng học hoàn chỉnh và dữ liệu được lưu. Đây chưa phải bản production quy mô lớn và chưa chấm phát âm ở cấp độ âm vị như ELSA.

## 2. Kiến trúc đã thống nhất

Hệ thống gồm hai source độc lập:

```text
Trình duyệt
    |
    v
english-with-hai (Yii2/PHP)
    - Giao diện và xác thực người dùng
    - Khóa học, bài luyện, lịch sử, tiến độ
    - Kiểm tra dữ liệu và phân quyền
    - Không đưa Gemini API key ra trình duyệt
    |
    | Internal HTTP API + Bearer key
    v
english-with-hai-ai (FastAPI/Python)
    - Gọi Gemini
    - Quản lý prompt và JSON schema
    - Sinh/chấm nội dung cho 4 kỹ năng
    - Retry, timeout, log và chuẩn hóa lỗi
```

Phân chia trách nhiệm:

| Thành phần | Trách nhiệm |
| --- | --- |
| Yii2 | UI, auth, business logic, database, tiến độ, lịch sử, review scheduling |
| FastAPI | Gemini, prompt, structured output, xử lý AI và media |
| Gemini | Sinh bài, giải thích, chấm nội dung/ngữ pháp/từ vựng |
| LanguageTool local | Fallback cho kiểm tra ngữ pháp khi Gemini không dùng được |
| Trình duyệt | Thu âm, phát âm thanh và tương tác giao diện |

Nguyên tắc bắt buộc:

- Gemini API key chỉ nằm trong `.env` của backend Python và không commit Git.
- Yii2 chỉ gọi FastAPI bằng internal key.
- Không xử lý business logic trong view.
- View chỉ render dữ liệu; controller điều phối; service xử lý nghiệp vụ; model/form model kiểm tra dữ liệu.
- JavaScript phía Yii2 dùng jQuery theo phong cách hiện tại của dự án.
- SCSS/CSS nằm trong file asset, không dùng inline CSS.
- Không xoay vòng nhiều tài khoản để né quota. Khi Gemini lỗi/hết quota thì dùng chuỗi fallback hợp lệ.

## 3. Phạm vi bản beta một tuần

### 3.1. Reading

- Chọn CEFR A1–C1 và chủ đề.
- Gemini sinh bài đọc có độ dài phù hợp cấp độ.
- Các dạng câu hỏi: trắc nghiệm, đúng/sai, ý chính, từ vựng theo ngữ cảnh.
- Chấm từng câu và giải thích vì sao đúng/sai.
- Lưu bài đã sinh để tránh gọi Gemini lặp lại.
- Lưu lượt làm, điểm, thời gian và lỗi.

### 3.2. Listening

- Chọn cấp độ, chủ đề và tốc độ phát.
- Sinh đoạn hội thoại hoặc độc thoại phù hợp cấp độ.
- Bài nghe hiểu và chép chính tả.
- Cho nghe lại; transcript chỉ hiện sau khi nộp bài.
- Bản beta ưu tiên Web Speech/Speech Synthesis hoặc audio đã cache.
- Lưu điểm, số lượt nghe và lỗi nghe sai.

### 3.3. Writing

- Giữ luồng luyện câu hiện có.
- Thêm luyện đoạn văn ngắn theo chủ đề/cấp độ.
- Chấm các tiêu chí: đúng ý, ngữ pháp, từ vựng, tự nhiên và mạch lạc.
- Chỉ hiện “Cần cải thiện” khi thật sự có góp ý.
- Không hiện đáp án mẫu mặc định; ưu tiên gợi ý theo từng bước.
- Lưu lỗi thường gặp để tạo bài ôn cá nhân hóa.
- Giữ fallback: Gemini → LanguageTool local → bộ kiểm tra deterministic.

### 3.4. Speaking

- Ghi âm trực tiếp trên trình duyệt.
- Chuyển giọng nói thành transcript.
- Gemini chấm mức độ trả lời đúng chủ đề, ngữ pháp, từ vựng và độ trôi chảy dựa trên transcript/metadata.
- Có bài đọc câu, trả lời câu hỏi và role-play ngắn.
- Lưu transcript, kết quả và metadata; audio chỉ lưu khi người dùng đồng ý.
- Ghi rõ đây chưa phải chấm phát âm âm vị chính xác.

### 3.5. Hệ thống học chung

- Dashboard tiến độ theo từng kỹ năng.
- Lịch sử làm bài và xem lại lỗi.
- Hồ sơ năng lực theo CEFR/kỹ năng.
- Danh sách lỗi thường gặp.
- Bài ôn hằng ngày ưu tiên kỹ năng yếu và lỗi lặp lại.
- Theo dõi chi phí/lượt gọi AI mà không lưu API key hay dữ liệu nhạy cảm vào log.

## 4. Thiết kế dữ liệu dự kiến

Ưu tiên mô hình dùng chung thay vì tạo một bảng riêng cho mỗi dạng bài.

### `skill_activity`

Lưu nội dung bài tập đã sinh hoặc biên soạn.

| Cột | Ý nghĩa |
| --- | --- |
| `id` | Khóa chính |
| `skill` | `reading`, `listening`, `writing`, `speaking` |
| `activity_type` | Dạng bài |
| `level` | CEFR A1–C1 |
| `topic` | Chủ đề |
| `content_json` | Nội dung và câu hỏi đã chuẩn hóa |
| `source` | `ai`, `manual`, `imported` |
| `status` | draft/active/archived |
| `content_hash` | Chống sinh trùng và phục vụ cache |
| `created_at`, `updated_at` | Thời gian |

### `skill_attempt`

Lưu mỗi lần người dùng làm bài.

| Cột | Ý nghĩa |
| --- | --- |
| `id` | Khóa chính |
| `user_id`, `course_id`, `activity_id` | Quan hệ |
| `skill`, `activity_type`, `level` | Ngữ cảnh lượt làm |
| `answer_json` | Câu trả lời/transcript |
| `score` | Điểm chuẩn hóa 0–100 |
| `feedback_json` | Điểm mạnh, lỗi và giải thích |
| `ai_metadata_json` | Provider, model, latency, prompt version |
| `duration_seconds` | Thời gian làm |
| `completed_at`, `created_at` | Thời gian |

### `skill_progress`

Lưu vị trí hiện tại và tiến độ theo bộ lọc để reload không nhảy sai bài.

| Cột | Ý nghĩa |
| --- | --- |
| `user_id`, `course_id`, `skill` | Khóa nghiệp vụ |
| `level`, `activity_type` | Bộ lọc hiện tại |
| `current_activity_id` | Bài đang mở, không phải “bài chưa hoàn thành kế tiếp” |
| `completed_count`, `attempt_count` | Thống kê |
| `last_score`, `last_practiced_at` | Tiến độ gần nhất |

### Giai đoạn tiếp theo

- `learner_error`: lỗi đã chuẩn hóa, tần suất và lần xuất hiện gần nhất.
- `learner_skill_profile`: điểm năng lực từng kỹ năng/CEFR.
- `review_item`: hàng đợi ôn tập có spaced repetition.
- `ai_usage_log`: số request, latency, trạng thái và token usage nếu API trả về.

Migration phải có index cho các truy vấn theo `user_id`, `course_id`, `skill`, `level`, `current_activity_id` và `created_at`.

## 5. API FastAPI dự kiến

Tất cả endpoint dùng prefix `/api/v1`, Bearer internal key, timeout rõ ràng và response JSON có schema cố định.

### Reading

- `POST /api/v1/reading/generate`
- `POST /api/v1/reading/evaluate`
- `POST /api/v1/reading/explain`

### Listening

- `POST /api/v1/listening/generate`
- `POST /api/v1/listening/evaluate`
- `POST /api/v1/audio/synthesize`

### Writing

- `POST /api/v1/writing/evaluate` — đã có nền tảng.
- `POST /api/v1/writing/hint`
- `POST /api/v1/writing/explain`

### Speaking

- `POST /api/v1/speaking/generate`
- `POST /api/v1/speaking/transcribe`
- `POST /api/v1/speaking/evaluate`
- `POST /api/v1/speaking/roleplay` — có thể hoãn sang phase 2 nếu thiếu thời gian.

Response chung nên có cấu trúc:

```json
{
  "success": true,
  "data": {},
  "metadata": {
    "provider": "gemini",
    "model": "configured-in-env",
    "prompt_version": "...",
    "latency_ms": 0
  },
  "error": null
}
```

Không hard-code model Gemini trong Yii2. Model được cấu hình ở backend Python để có thể đổi mà không sửa giao diện.

## 6. Kế hoạch thực hiện trong 7 ngày

### Ngày 1 — Nền tảng dùng chung

- Chốt API contract và JSON schema.
- Tạo migration/model cho `skill_activity`, `skill_attempt`, `skill_progress`.
- Tạo Yii2 service client chung gọi FastAPI.
- Chuẩn hóa authentication, timeout, retry và error mapping.
- Tạo navigation và trang tổng quan 4 kỹ năng.
- Viết fixture/seed tối thiểu phục vụ phát triển không phụ thuộc AI.

Kết quả cuối ngày: chọn được một kỹ năng, mở bài mẫu, lưu và đọc lại tiến độ.

### Ngày 2 — Reading hoàn chỉnh

- FastAPI: generate/evaluate/explain.
- Yii2: bộ lọc level/topic, trang bài đọc, câu hỏi và kết quả.
- Cache nội dung sinh bởi AI.
- Lưu attempt/progress và hỗ trợ trước/sau.
- Test validation, quyền truy cập và reload đúng bài.

Kết quả cuối ngày: hoàn thành trọn luồng Reading từ chọn bài đến xem giải thích.

### Ngày 3 — Listening hoàn chỉnh

- FastAPI: sinh script, câu hỏi và dữ liệu audio.
- Yii2: player, tốc độ, số lần nghe, quiz và dictation.
- Không lộ transcript trước khi nộp.
- Cache/reuse audio hoặc dùng speech synthesis cho beta.
- Lưu attempt/progress.

Kết quả cuối ngày: nghe, làm bài, chấm và xem transcript/giải thích.

### Ngày 4 — Nâng cấp Writing

- Tách rõ form model, domain service và view.
- Thêm chế độ câu/đoạn văn và gợi ý nhiều cấp.
- Chuẩn hóa rubric và lỗi ngữ pháp.
- Ghi `learner_error` hoặc cấu trúc tương đương.
- Kiểm tra fallback Gemini → LanguageTool → deterministic.
- Giữ navigation, vị trí bài hiện tại và responsive một màn hình.

Kết quả cuối ngày: Writing ổn định, feedback hữu ích và không bị mất tiến độ.

### Ngày 5 — Speaking beta

- UI xin quyền microphone, ghi âm, phát lại và xóa bản ghi.
- Transcript và màn hình xác nhận trước khi gửi chấm.
- FastAPI: transcribe/evaluate hoặc adapter phù hợp với Gemini hiện tại.
- Chấm nội dung, grammar, vocabulary, fluency proxy.
- Thêm bài đọc câu, trả lời tự do và role-play đơn giản nếu còn thời gian.

Kết quả cuối ngày: ghi âm → transcript → feedback → lưu lịch sử.

### Ngày 6 — Cá nhân hóa và dashboard

- Tổng hợp điểm theo kỹ năng và level.
- Xác định lỗi thường gặp.
- Tạo “Hôm nay nên học gì” bằng quy tắc deterministic trước, Gemini chỉ hỗ trợ giải thích/gợi ý.
- Tạo danh sách ôn tập và trang lịch sử.
- Bổ sung loading, empty state và thông báo lỗi thân thiện.

Kết quả cuối ngày: người học thấy điểm yếu và có lộ trình ôn hằng ngày.

### Ngày 7 — QA, bảo mật và bàn giao

- Unit test PHP/Python; integration test cho API.
- Smoke test đầy đủ bốn kỹ năng.
- Test Gemini timeout, 429, 5xx, JSON lỗi và fallback.
- Kiểm tra CSRF, auth, ownership, giới hạn file/audio, MIME type và rate limit.
- Kiểm tra desktop/mobile và các chiều cao màn hình phổ biến.
- Viết hướng dẫn setup, migration, env, chạy service và troubleshooting.
- Không sửa ngoài phạm vi; rà soát diff trước khi commit.

Kết quả cuối ngày: bản beta có thể demo và tiếp tục phát triển an toàn.

## 7. Thứ tự triển khai kỹ thuật

Trong mỗi kỹ năng, làm theo thứ tự sau:

1. Chốt request/response schema.
2. Viết Pydantic model và provider/service ở FastAPI.
3. Viết test FastAPI bằng payload cố định/mock provider.
4. Tạo form model/service/controller ở Yii2.
5. Tạo view, SCSS và jQuery.
6. Lưu attempt/progress trong transaction.
7. Test reload, previous/next, filter level và trạng thái lỗi.
8. Test end-to-end với Gemini thật sau cùng để tiết kiệm quota.

## 8. Chiến lược Gemini và fallback

Luồng mặc định:

```text
Gemini request
    -> retry giới hạn với backoff cho lỗi tạm thời
    -> nếu thất bại: trả lỗi chuẩn về Yii2
    -> Yii2 dùng fallback phù hợp từng kỹ năng
```

Fallback theo kỹ năng:

- Writing: LanguageTool local, sau đó bộ kiểm tra deterministic.
- Reading: dùng activity đã cache/seed; chấm đáp án deterministic.
- Listening: dùng script/audio đã cache; chấm đáp án deterministic.
- Speaking: vẫn cho lưu bản ghi/transcript nháp; thông báo chấm AI tạm thời chưa khả dụng.

Các biện pháp tiết kiệm token:

- Cache activity theo level/topic/content hash.
- Chỉ gửi dữ liệu cần thiết, không gửi toàn bộ lịch sử học.
- Dùng structured output và prompt ngắn, có version.
- Chấm quiz đúng/sai ở Yii2; Gemini chỉ giải thích hoặc xử lý nội dung mở.
- Giới hạn độ dài input/output theo từng activity type.
- Theo dõi usage và latency để phát hiện prompt tốn kém.

## 9. Bảo mật và quyền riêng tư

- Không commit `.env`, Gemini API key hoặc internal bearer key.
- Nếu key từng xuất hiện trong ảnh/chat/log thì phải rotate.
- Không cho browser gọi thẳng Gemini.
- Mọi attempt phải kiểm tra đúng `user_id` sở hữu.
- Audio có giới hạn dung lượng, thời lượng, MIME type và tần suất upload.
- Mặc định xóa file audio tạm sau khi xử lý; chỉ lưu lâu dài khi có mục đích rõ ràng và người dùng đồng ý.
- Log không chứa API key, bearer token, audio thô hoặc toàn bộ nội dung nhạy cảm.
- Thêm rate limit theo user và endpoint AI.

## 10. Kiểm thử bắt buộc

### Backend Python

- Pydantic validation cho request/response.
- Gemini trả JSON hợp lệ/không hợp lệ.
- Timeout, 429, 500 và retry.
- Nội dung quá dài hoặc thiếu trường.
- Prompt version và metadata được trả đúng.

### Yii2

- Form validation và access control.
- Transaction khi lưu attempt + progress.
- Reload vẫn ở đúng `current_activity_id`.
- Previous/next không làm tăng completed count sai.
- Thay level tải đúng tập bài và tiến độ tương ứng.
- Feedback rỗng không tạo tiêu đề “Cần cải thiện”.
- XSS/HTML từ dữ liệu AI được encode đúng.

### End-to-end

- Hoàn thành ít nhất một bài mỗi kỹ năng.
- FastAPI tắt hoặc Gemini hết quota nhưng trang không crash.
- Người dùng A không xem/sửa được attempt của người dùng B.
- UI không bị che nút ở độ phân giải laptop phổ biến.

## 11. Tiêu chí hoàn thành bản beta

Chỉ xem là hoàn thành khi:

- Cả bốn kỹ năng có luồng bắt đầu → làm bài → chấm → lưu → xem lại.
- Tiến độ và bài hiện tại không mất khi reload.
- Có level A1–C1 hoặc tập level đã thống nhất cho từng kỹ năng.
- Gemini key không xuất hiện trong PHP, JavaScript, Git hoặc response frontend.
- Lỗi AI không làm vỡ trang và có fallback/thông báo phù hợp.
- Có test tự động cho logic quan trọng và checklist smoke test.
- Có tài liệu setup cho cả Yii2 và FastAPI.

## 12. Ngoài phạm vi tuần đầu

Các hạng mục sau chuyển sang phase 2:

- Chấm phát âm theo âm vị và đánh dấu chính xác từng âm sai.
- Gemini Live realtime production-grade.
- Band score IELTS chính thức hoặc cam kết tương đương giám khảo.
- CMS nội dung đầy đủ cho giáo viên.
- Object storage/CDN và pipeline xử lý audio quy mô lớn.
- Thanh toán, gói thuê bao và quota thương mại.
- Hệ thống notification/streak/gamification hoàn chỉnh.
- Load test và triển khai nhiều instance.

## 13. Checklist bắt đầu ở phiên làm việc sau

- [x] Kiểm tra toàn bộ thay đổi đang staged/unstaged; không ghi đè code hiện có.
- [x] Đọc quy ước/kiến trúc mới nhất của cả hai repository.
- [x] Chạy test và ghi lại baseline trước khi sửa.
- [x] Chốt migration và API contract dùng chung.
- [x] Triển khai Ngày 1 theo mục 6.
- [x] Triển khai Ngày 2 theo mục 6.
- [x] Mỗi ngày cập nhật trạng thái trực tiếp trong tài liệu này.

## 14. Nhật ký triển khai

| Ngày | Trạng thái | Nội dung đã làm | Vấn đề còn lại |
| --- | --- | --- | --- |
| Ngày 1 | Hoàn thành | Contract/JSON Schema v1; `skill_activity`, `skill_attempt`, `skill_progress`, `skill_preference`; 4 seed activities; chọn/lưu A1–C1 riêng cho từng kỹ năng; Yii AI client; FastAPI capabilities/error envelope và sinh activity bằng Gemini; cache bài AI vào database; dashboard và trang bài mẫu 4 kỹ năng; lưu/khôi phục vị trí | Writing endpoint đánh giá giữ response cũ đến Ngày 4 để tương thích |
| Ngày 2 | Hoàn thành | Reading hoàn chỉnh: level và chủ đề; Gemini sinh/cache passage với 3–5 câu hỏi kèm giải thích; endpoint chấm deterministic không tốn token; form trắc nghiệm jQuery; kết quả từng câu; attempt/progress transaction; bài trước/sau; reload đúng bài và kết quả gần nhất; fallback chấm local khi FastAPI lỗi | Chưa bổ sung kho nội dung thủ công ngoài seed A1; người học có thể sinh thêm theo chủ đề |
| Ngày 3 | Chưa bắt đầu |  |  |
| Ngày 4 | Chưa bắt đầu |  |  |
| Ngày 5 | Chưa bắt đầu |  |  |
| Ngày 6 | Chưa bắt đầu |  |  |
| Ngày 7 | Chưa bắt đầu |  |  |
