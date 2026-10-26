# Kế hoạch triển khai 4 kỹ năng và Admin Dashboard

> Dự án: EnglishWithHai
>
> Ngày lập kế hoạch ban đầu: 22/10/2026
>
> Ngày cập nhật lại phạm vi: 23/10/2026
>
> Trạng thái: Đang triển khai — nền tảng dùng chung và đủ bốn kỹ năng đã hoàn thành về chức năng

## 1. Mục tiêu bản beta

Xây dựng một hệ thống học tiếng Anh có bốn kỹ năng và khu vực quản trị dùng được trên local:

- Reading: đọc bài, trả lời câu hỏi, xem giải thích và lưu tiến độ.
- Listening: nghe hội thoại/độc thoại, làm bài hiểu nội dung và chép chính tả.
- Writing: luyện câu và đoạn văn, nhận góp ý về ý nghĩa, ngữ pháp, từ vựng và độ tự nhiên.
- Speaking: ghi âm, tạo transcript và nhận góp ý dựa trên transcript cùng metadata.
- Hệ thống chung: tiến độ theo CEFR, lịch sử, lỗi thường gặp và gợi ý ôn tập.
- Admin Dashboard: quản lý người học, khóa học, nội dung luyện tập, tiến độ và tình trạng AI.

Bản beta phải có luồng bắt đầu → làm bài → chấm → lưu → xem lại. Đây chưa phải hệ thống production quy mô lớn và chưa chấm phát âm ở cấp độ âm vị như ELSA.

## 2. Trạng thái thực tế hiện tại

### 2.1. Ma trận tiến độ

| Hạng mục | Trạng thái | Ghi chú |
| --- | --- | --- |
| Nền tảng dữ liệu 4 kỹ năng | Hoàn thành | Có activity, attempt, progress và preference |
| Kết nối Yii2 → FastAPI → Gemini | Hoàn thành | API key chỉ nằm ở Python; Yii dùng internal key |
| CEFR A1–C1 theo từng kỹ năng | Hoàn thành | Lưu lựa chọn và tiến độ riêng theo level |
| Trang tổng quan 4 kỹ năng | Hoàn thành | Có khóa học, skill card và khôi phục vị trí |
| Reading | Hoàn thành chức năng | Còn thiếu test Yii2 tự động và kho bài thủ công đa level |
| Listening | Hoàn thành chức năng | Có player, quiz + dictation, chấm/lưu tiến độ và generate theo level/topic |
| Writing | Hoàn thành | Có sentence/paragraph, hint nhiều cấp, rubric chuẩn hóa, learner error và tiến độ dùng chung |
| Speaking | Hoàn thành beta | Có microphone, consent, transcript xác nhận, rubric, fallback và lưu audio opt-in |
| Cá nhân hóa | Hoàn thành | Có learner profile theo skill/level, error aggregation, deterministic recommendation, history và review queue |
| Admin cơ bản | Hoàn thành | Login admin, branding EnglishWithHai, layout responsive và CRUD nền tảng |
| Admin vận hành 4 kỹ năng | Hoàn thành | Dashboard, content management, learner journey, progress/attempt và AI operations đã hoàn thành |
| QA/release | Một phần | Python, Listening, Writing, Speaking, learner dashboard và Admin dashboard đã có automated test/E2E; Reading còn thiếu E2E |

### 2.2. Phần đã hoàn thành

#### Nền tảng dùng chung

- API contract và JSON Schema v1.
- Các bảng/model `skill_activity`, `skill_attempt`, `skill_progress`, `skill_preference`.
- Index phục vụ truy vấn theo user, course, skill, level và activity hiện tại.
- Bốn seed activity A1 để phát triển không phụ thuộc Gemini.
- Chọn và lưu A1–C1 riêng cho Reading, Listening, Writing và Speaking.
- Yii2 AI client dùng internal Bearer key, timeout và error mapping.
- FastAPI có health, capabilities, response envelope và structured output.
- Gemini sinh activity theo skill, level và topic; Yii2 cache vào database.
- Dashboard người học và trang bài mẫu cho bốn kỹ năng.
- Lưu/khôi phục `current_activity_id` thay vì tự nhảy sang bài kế tiếp.

#### Reading

- Lọc theo level và topic.
- Gemini sinh passage với 3–5 câu hỏi và giải thích.
- ActiveForm và jQuery cho phần làm bài.
- Chấm deterministic, không tiêu tốn token Gemini.
- Giải thích được trả cùng kết quả đánh giá; không cần request `/explain` riêng.
- Lưu attempt/progress trong transaction.
- Điều hướng bài trước/sau và khôi phục kết quả gần nhất khi reload.
- Fallback chấm local khi FastAPI không khả dụng.
- FastAPI có test schema, authentication, generation và Reading evaluation.

#### Listening

- ActiveForm và jQuery cho player, quiz và chép chính tả.
- Lấy transcript qua endpoint playback có xác thực; không render transcript trên trang trước khi nộp.
- Gemini TTS và private audio cache hỗ trợ phát, dừng, nghe lại và tốc độ 0.75×/1×/1.25×.
- Tốc độ mặc định theo CEFR và schema AI có `speech_rate`.
- Chấm deterministic: nghe hiểu 60%, độ chính xác chép chính tả 40%; bỏ qua chữ hoa và dấu câu.
- Hiện đáp án, giải thích, từ thiếu/thừa và transcript sau khi nộp.
- Lưu play count, playback rate, duration, attempt và progress trong transaction.
- Lọc topic, previous/next và khôi phục kết quả gần nhất khi reload.
- Gemini generate/cache transcript và số câu hỏi theo level; có test FastAPI và unit test PHP.

#### Speaking

- Ba dạng bài `read_aloud`, `short_answer` và `role_play`; generate/cache theo level/topic.
- MediaRecorder chỉ xin quyền mic sau consent, có giới hạn 120 giây, timer, phát lại, ghi lại và xóa trước khi nộp.
- Gemini audio understanding tạo transcript; người học luôn có thể sửa/nhập transcript thủ công và phải xác nhận trước khi chấm.
- Rubric content 40, grammar 25, vocabulary 20 và fluency proxy deterministic 15 điểm từ WPM, số từ, thời lượng và từ đệm.
- Lưu `SkillAttempt`/`SkillProgress`; khi AI lỗi vẫn lưu transcript dạng attempt chưa hoàn tất để không mất bài.
- Audio upload tạm không được giữ lại; chỉ lưu private và gắn `speaking_audio` khi người học chọn opt-in.
- Playback bản ghi đã lưu kiểm tra enrollment, ownership và activity trước khi stream.
- FastAPI test contract/provider; PHP unit test form/rubric; Chrome E2E cho unsupported browser, permission denied, AI unavailable và reload.

### 2.3. Giới hạn cần ghi nhận

- Kho nội dung local đã có 300 bài cho mỗi kỹ năng Reading, Listening, Writing và Speaking, phủ 6 topic × 5 level × 10 bài.
- Chưa có test Yii2 tự động cho Reading, ownership, transaction, reload và previous/next.
- Endpoint giải thích Reading được gộp vào evaluate, khác với bản kế hoạch cũ nhưng giảm request và token.
- Speaking đánh giá dựa trên transcript và metadata thời lượng; chưa chấm accent/âm vị chính xác và chưa phải speech-to-text realtime production-grade.
- Audio được sinh phía server và cache theo transcript/voice/speed/model; cleanup hiện an toàn theo tham chiếu và thời gian chờ, nhưng object storage/CDN vẫn nằm ngoài phạm vi beta.

## 3. Kiến trúc thống nhất

```text
Trình duyệt
    |
    v
english-with-hai (Yii2)
    ├── frontend: trải nghiệm học của người dùng
    ├── backend: Admin Dashboard
    ├── common: model, service dùng chung
    └── console: migration, seed, maintenance command
    |
    | Internal HTTP API + Bearer key
    v
english-with-hai-ai (FastAPI)
    ├── Gemini provider
    ├── prompt + Pydantic schema
    ├── generation/evaluation service
    └── retry, timeout, error envelope và metadata
```

Phân chia trách nhiệm:

| Thành phần | Trách nhiệm |
| --- | --- |
| Yii2 frontend | UI học tập, auth, business flow, validation phía ứng dụng |
| Yii2 backend | Quản trị nội dung, người dùng, tiến độ và vận hành AI |
| Yii2 common/service | Nghiệp vụ, database, ownership, transaction và fallback |
| FastAPI | Gemini, prompt, structured output, media adapter và lỗi nhà cung cấp |
| Gemini | Sinh nội dung và đánh giá câu trả lời mở |
| LanguageTool | Fallback Writing khi Gemini không khả dụng |
| Trình duyệt | jQuery UI, phát âm thanh, thu âm và Web Speech khi phù hợp |

Nguyên tắc bắt buộc:

- Không đặt business logic/query phức tạp trong view.
- Controller chỉ điều phối; Form Model validate; Service xử lý nghiệp vụ.
- View Yii2 dùng ActiveForm, GridView, DetailView và helper phù hợp.
- JavaScript dùng jQuery theo convention của dự án.
- SCSS/CSS nằm trong asset; không dùng inline CSS hoặc inline event handler.
- Gemini API key chỉ nằm trong `.env` của FastAPI và không commit Git.
- Browser không gọi trực tiếp Gemini hay FastAPI nội bộ.
- Không xoay vòng tài khoản để né quota; khi hết quota phải fallback hợp lệ.

## 4. Phạm vi chức năng người học

### 4.1. Reading

- Chọn CEFR A1–C1 và chủ đề.
- Bài đọc phù hợp độ dài/cấp độ.
- Câu hỏi trắc nghiệm, đúng/sai, ý chính và từ vựng theo ngữ cảnh.
- Chấm từng câu và giải thích sau khi nộp.
- Lưu bài AI, lượt làm, điểm, thời gian và tiến độ.
- Xem lại bài cũ và kết quả gần nhất.

### 4.2. Listening

- Chọn level, topic và tốc độ phát.
- Hội thoại hoặc độc thoại phù hợp CEFR.
- Hai chế độ: nghe hiểu và chép chính tả.
- Transcript chỉ xuất hiện sau khi nộp.
- Cho nghe lại và lưu số lượt phát.
- Dùng Gemini TTS và private audio cache; trình duyệt chỉ nhận URL stream đã xác thực.
- Lưu attempt/progress, đáp án sai và thời gian.

### 4.3. Writing

- Giữ luyện dịch câu hiện tại.
- Thêm viết đoạn văn theo topic/level.
- Rubric: đúng ý, grammar, vocabulary, naturalness, coherence và mechanics.
- Chỉ hiện “Cần cải thiện” khi thật sự có góp ý.
- Không hiện đáp án mẫu mặc định; gợi ý theo nhiều cấp.
- Lưu lỗi chuẩn hóa để phục vụ ôn tập.
- Fallback: Gemini → LanguageTool → deterministic checker.

### 4.4. Speaking

- Xin quyền microphone rõ ràng.
- Ghi âm, phát lại, ghi lại và xóa trước khi gửi.
- Chuyển giọng nói thành transcript và cho người dùng xác nhận.
- Chấm content relevance, grammar, vocabulary và fluency proxy.
- Các dạng bài: đọc câu, trả lời câu hỏi và role-play ngắn.
- Lưu transcript, feedback và metadata; audio chỉ lưu khi người dùng đồng ý.
- Hiển thị rõ đây không phải chấm phát âm âm vị chính xác.

### 4.5. Học tập chung

- Dashboard điểm/progress theo skill và CEFR.
- Lịch sử attempt và xem lại lỗi.
- Hồ sơ năng lực theo kỹ năng.
- Danh sách lỗi thường gặp.
- “Hôm nay nên học gì” theo rule deterministic.
- Hàng đợi ôn tập ưu tiên kỹ năng yếu và lỗi lặp lại.

## 5. Phạm vi Admin Dashboard

### 5.1. Hiện trạng backend

Backend hiện đã có:

- Đăng nhập riêng và kiểm tra `is_admin`.
- `AdminController` bảo vệ các controller quản trị.
- Dashboard đếm tổng user, course, word và enrollment.
- CRUD User, Course, Word, UserCourse và UserWordProgress.

Các vấn đề cần refactor:

- Dashboard query trực tiếp trong controller và mới chỉ có số đếm cơ bản.
- Branding cũ “CONCEPT” chưa đồng nhất EnglishWithHai.
- Layout/view còn inline style và link avatar từ dịch vụ ngoài.
- Chưa có responsive sidebar/mobile navigation hoàn chỉnh.
- Chưa có quản trị SkillActivity, SkillAttempt, SkillProgress và AI usage.
- Chưa có audit log cho thao tác quản trị quan trọng.

### 5.2. Dashboard tổng quan

Các KPI bắt buộc:

- Tổng người dùng, người dùng hoạt động 7/30 ngày.
- Tổng khóa học và lượt đăng ký.
- Tổng activity theo skill, level, source và status.
- Tổng attempt hôm nay/7 ngày/30 ngày.
- Điểm trung bình theo Reading, Listening, Writing và Speaking.
- Tỷ lệ hoàn thành theo skill/level.
- Số request AI thành công, lỗi, timeout, 429 và latency trung bình.
- Activity mới sinh gần đây và lỗi hệ thống gần đây.

Biểu đồ tối thiểu:

- Attempt theo ngày.
- Phân bố người học theo skill và CEFR.
- Điểm trung bình theo skill.
- Tỷ lệ thành công/lỗi của AI provider.

Mọi thống kê phải do `AdminDashboardService` hoặc query service cung cấp; view chỉ render DTO/array đã chuẩn hóa.

### 5.3. Quản lý nội dung luyện tập

- Danh sách/filter `SkillActivity` theo course, skill, type, level, topic, source và status.
- Tạo/sửa activity bằng Form Model; không bắt admin sửa raw JSON nếu có thể tránh.
- Preview đúng giao diện người học trước khi publish.
- Trạng thái draft → active → archived.
- Duplicate activity và chống trùng bằng `content_hash`.
- Sinh activity mới qua FastAPI từ Admin với xác nhận rõ ràng.
- Regenerate chỉ tạo bản mới; không âm thầm ghi đè bài đã có attempt.
- Bulk publish/archive bằng POST và CSRF.

### 5.4. Quản lý người học

- Tìm kiếm theo username, email, trạng thái và quyền admin.
- Xem khóa học đã đăng ký.
- Xem progress theo skill/level.
- Xem lịch sử attempt, điểm và feedback.
- Khóa/mở tài khoản bằng POST; không xóa cứng user đã có lịch sử.
- Cấp/thu hồi admin có xác nhận và audit log.
- Không hiển thị password hash, auth key, bearer key hoặc dữ liệu nhạy cảm.

### 5.5. Theo dõi học tập

- Grid attempt có filter user/course/skill/level/date/score.
- Detail attempt hiển thị answer, feedback và AI metadata an toàn.
- Progress dashboard theo user và course.
- Phát hiện progress lỗi: activity bị archive, count không khớp hoặc current activity không tồn tại.
- Cho phép tác vụ sửa/rebuild progress có xác nhận và audit.

### 5.6. AI Operations

- Health và capabilities của FastAPI.
- Provider/model hiện tại nhưng không bao giờ hiển thị API key.
- Request count, latency, status, fallback và lỗi đã chuẩn hóa.
- Filter theo endpoint, skill, provider, model và thời gian.
- Nút kiểm tra kết nối dùng POST/AJAX, có timeout và quyền admin.
- Không hiển thị toàn bộ prompt/answer nhạy cảm trong log.
- Có cảnh báo khi lỗi AI tăng hoặc quota/429 xuất hiện liên tục.

### 5.7. Audit và phân quyền

- Bản beta tiếp tục dùng `is_admin` và `AdminController` thống nhất.
- Tạo `admin_audit_log` cho publish/archive, đổi quyền, khóa user và sửa progress.
- Ghi admin ID, action, entity, entity ID, metadata an toàn và timestamp.
- Không cho admin tự thu hồi quyền cuối cùng của hệ thống nếu chưa có admin thay thế.
- RBAC nhiều vai trò như content editor/support chuyển sang phase 2.

## 6. Thiết kế dữ liệu

### 6.1. Bảng đã có

| Bảng | Vai trò |
| --- | --- |
| `skill_activity` | Nội dung bài luyện đã sinh/biên soạn |
| `skill_attempt` | Mỗi lần người dùng nộp bài |
| `skill_progress` | Vị trí và tiến độ theo skill/level/type |
| `skill_preference` | Level người dùng chọn riêng theo kỹ năng |
| `writing_attempt` | Lượt làm Writing cũ trong giai đoạn chuyển đổi |
| `writing_progress` | Tiến độ Writing cũ trong giai đoạn chuyển đổi |

### 6.2. Bảng cần bổ sung

| Bảng | Mục đích | Giai đoạn |
| --- | --- | --- |
| `learner_error` | Lỗi chuẩn hóa, tần suất và lần xuất hiện gần nhất | Writing/Personalization |
| `learner_skill_profile` | Điểm tổng hợp theo user/skill/level | Personalization |
| `review_item` | Hàng đợi ôn tập và lịch SRS | Personalization |
| `ai_usage_log` | Endpoint, provider, model, latency, status và token nếu có | Admin AI Ops |
| `admin_audit_log` | Theo dõi thao tác quản trị quan trọng | Admin/Security |

Các bảng log không lưu API key, bearer token, audio thô hoặc toàn bộ dữ liệu nhạy cảm.

## 7. API FastAPI

### 7.1. Đã có

- `GET /health/live`
- `GET /health/ready`
- `GET /api/v1/system/capabilities`
- `POST /api/v1/{skill}/generate`
- `POST /api/v1/reading/evaluate`
- `POST /api/v1/writing/evaluate`

### 7.2. Cần bổ sung

- `POST /api/v1/listening/evaluate` nếu cần chuẩn hóa explanation; quiz vẫn ưu tiên chấm deterministic.
- `POST /api/v1/writing/hint` cho gợi ý nhiều cấp.
- `POST /api/v1/speaking/transcribe` hoặc adapter speech-to-text phù hợp.
- `POST /api/v1/speaking/evaluate`.

Không tạo endpoint `/explain` riêng nếu evaluate đã trả explanation đầy đủ. Không hard-code model Gemini trong Yii2.

## 8. Lộ trình mới — 10 ngày triển khai

Kế hoạch được mở rộng từ 7 lên 10 ngày vì bổ sung Admin Dashboard. Ngày 1–7 đã hoàn thành; còn 3 ngày triển khai.

### Ngày 1 — Nền tảng dùng chung — Hoàn thành

- API contract, schema, migration/model dùng chung.
- Internal API client, authentication và error envelope.
- Seed activity, navigation, dashboard 4 kỹ năng.
- CEFR preference và progress theo từng skill/level.

Kết quả: chọn kỹ năng, mở bài mẫu và khôi phục đúng vị trí.

### Ngày 2 — Reading — Hoàn thành chức năng

- Generate/cache Reading theo level/topic.
- Quiz, evaluate, explanation, attempt/progress transaction.
- Previous/next, reload đúng bài và kết quả gần nhất.
- Local deterministic fallback.

Nợ kỹ thuật chuyển sang Ngày 10: test Yii2 tự động và bổ sung fixture đa level.

### Ngày 3 — Listening — Hoàn thành

- Chốt schema script, question, transcript, dictation và target speed.
- FastAPI generate dữ liệu Listening hợp lệ.
- Player dùng Gemini TTS với private persistent file cache ở Yii2; chọn tốc độ và replay.
- Quiz + dictation; không lộ transcript trước khi submit.
- Chấm deterministic phần objective, giải thích sau khi nộp.
- Lưu play count, duration, attempt và progress.
- Test reload, level/topic và FastAPI unavailable.

Definition of Done: nghe → trả lời/chép chính tả → chấm → transcript/explanation → lưu/xem lại.

Đã kiểm tra: PHP unit test cho chấm dictation và khóa audio cache; FastAPI test cho activity/TTS; smoke test Gemini trả WAV và Yii2 lưu metadata/file cache thành công. Chrome E2E chạy trên database test riêng, kiểm tra Media/HTTP Range 206, mặc định 1×, replay không gọi chuẩn bị audio lần hai, quiz + dictation, transcript sau submit và khôi phục kết quả sau reload.

Audio được lưu ngoài `runtime` tại private persistent storage, có bảng liên kết activity–audio và `last_accessed_at`. Console cleanup mặc định chạy dry-run; chỉ dọn file tạm, file hỏng và audio thực sự không còn được tham chiếu sau thời gian chờ.

### Ngày 4 — Writing thống nhất — Hoàn thành

- Rà lại luồng Writing câu hiện có và tách rõ Form Model/Service/View.
- Thêm chế độ sentence và paragraph.
- Thêm topic, level, word limit và hint nhiều cấp.
- Chuẩn hóa rubric và error code.
- Tạo/lưu `learner_error`.
- Giữ fallback Gemini → LanguageTool → deterministic.
- Đồng bộ navigation/progress với nền tảng skill dùng chung hoặc viết migration strategy rõ ràng.
- Test không hiện “Cần cải thiện” khi feedback rỗng.

Definition of Done: viết câu/đoạn → hint tùy chọn → chấm → lưu lỗi/progress → xem lại.

Đã hoàn thành: Writing sentence/paragraph dùng chung `SkillActivity`, `SkillAttempt` và `SkillProgress`; ActiveForm + jQuery; topic/level/word limit; hint ba cấp không trả đáp án hoàn chỉnh; rubric sáu nhóm với error code ổn định; tổng hợp `learner_error`; và fallback Gemini → LanguageTool → deterministic.

Đã kiểm tra: PHP unit test cho feedback hoàn hảo và hint fallback; FastAPI test cho schema, authentication, structured evaluation và hint; Chrome E2E trên database test riêng cho sentence/paragraph, hint không lộ đáp án, submit, không hiện “Cần cải thiện” khi rỗng và khôi phục kết quả sau reload. Browser test tắt AI để không dùng Gemini quota.

### Ngày 5 — Speaking beta — Hoàn thành

- UI microphone bằng MediaRecorder, có consent và giới hạn thời lượng.
- Phát lại, ghi lại, xóa và xác nhận transcript.
- Speech-to-text adapter; fallback cho phép nhập/sửa transcript thủ công.
- Chấm content, grammar, vocabulary và fluency proxy.
- Lưu transcript, attempt, progress và metadata.
- Xóa audio tạm sau xử lý; chỉ lưu khi người dùng đồng ý.
- Test permission denied, unsupported browser và AI unavailable.

Definition of Done: ghi âm → transcript → xác nhận → feedback → lưu lịch sử.

Đã hoàn thành: MediaRecorder + consent và giới hạn thời lượng; nghe lại/ghi lại/xóa; Gemini speech-to-text với fallback nhập tay; transcript bắt buộc xác nhận; rubric content/grammar/vocabulary cùng fluency proxy; attempt/progress/reload; audio private chỉ lưu theo opt-in; và ba dạng bài đọc thành tiếng, trả lời ngắn, role-play.

Đã kiểm tra: 34 FastAPI test gồm inline audio contract, authentication, schema và deterministic fluency; 10 PHP unit test; Chrome E2E cho ghi âm/phát lại, lưu audio private theo opt-in, browser không hỗ trợ, permission denied, AI unavailable, lưu transcript và reload. Listening/Writing E2E vẫn qua sau thay đổi. Smoke test Gemini thật đã chạy TTS → transcription → structured Speaking evaluation thành công.

### Ngày 6 — Cá nhân hóa và learner dashboard — Hoàn thành

- Tạo `learner_skill_profile` và `review_item`.
- Tổng hợp điểm theo skill/level từ attempts.
- Thống kê learner errors.
- Trang lịch sử và xem lại attempt.
- “Hôm nay nên học gì” dùng rule deterministic.
- Tạo review queue ưu tiên điểm yếu/lỗi lặp lại.
- Bổ sung loading, empty state và error state.

Definition of Done: người học thấy điểm mạnh/yếu, lịch sử và bài nên học tiếp.

Đã hoàn thành: tạo `learner_skill_profile` và `review_item`; tổng hợp toàn bộ attempt theo skill/level với điểm trung bình, điểm gần đây, xu hướng và trạng thái năng lực; hiển thị lỗi Writing lặp lại; gợi ý “Hôm nay nên học gì” bằng rule deterministic ưu tiên review đến hạn, kỹ năng điểm thấp rồi kỹ năng ít luyện; review queue có priority, due date và thao tác đánh dấu đã ôn; lịch sử có filter course/skill/level; trang chi tiết attempt khôi phục đề bài, answer, feedback và metadata với ownership check. Dashboard có loading, empty và error state, cùng responsive UI.

Đã kiểm tra: migration chạy thành công trên database dev và test; 13 PHP unit test/39 assertions toàn bộ service suite; Chrome E2E cho profile, recommendation, lỗi thường gặp, review queue, lịch sử, attempt detail, đánh dấu đã ôn và chặn user xem attempt của user khác. Listening, Writing và Speaking E2E vẫn qua sau thay đổi.

### Ngày 7 — Admin foundation và dashboard — Hoàn thành

- Refactor backend layout theo EnglishWithHai.
- Loại bỏ inline CSS; tạo SCSS/CSS asset riêng.
- Responsive sidebar/topbar và menu rõ ràng.
- Tạo `AdminDashboardService` và DTO/view data.
- KPI, biểu đồ attempt/score/skill và recent activity.
- FastAPI health/capabilities card.
- Không query hoặc xử lý dữ liệu trong view.

Definition of Done: admin đăng nhập và theo dõi được tình trạng học tập/toàn hệ thống trên một dashboard chuyên nghiệp.

Đã hoàn thành: refactor toàn bộ backend layout theo EnglishWithHai; bỏ branding CONCEPT, external avatar fallback và toàn bộ inline CSS; thêm CSS/JS asset riêng, sidebar/topbar responsive cùng navigation có trạng thái active và accessibility state. Admin có switch VN/EN dùng chung cookie ngôn ngữ với trang người học và toàn bộ dashboard/login đã hỗ trợ i18n. `AdminDashboardService` trả `AdminDashboardData` đã chuẩn hóa, controller chỉ điều phối và view không thực hiện query.

Dashboard hiện có 6 KPI dạng ma trận, dải cảnh báo vận hành dựa trên dữ liệu thật, attempt chart chuyển được 7/14 ngày, điểm trung bình theo 4 skill, phân bố người học theo skill/CEFR, inventory activity theo status/source và hàng tổng, completion rate theo skill/level, recent attempts, recent content và FastAPI live/ready/capabilities card. Nút làm mới tải lại số liệu hiện tại; hai liên kết “Xem tất cả” mở danh sách chỉ đọc có phân trang cho lượt làm và bài luyện. Health check có timeout ngắn, không lộ key và tự chuyển disabled/degraded/offline mà không làm dashboard crash.

Đã kiểm tra: service chạy với MySQL dev có hơn 1.200 activity; 3 unit test cho KPI, time series, cảnh báo, tổng kho nội dung, score, completion, recent lists và AI disabled; toàn bộ PHP unit suite 27 test/16.228 assertions; Chrome E2E kiểm tra chuyển VN → EN → VN, refresh, chuyển biểu đồ 7/14 ngày, hai trang drill-down, branding, inventory, completion, secret safety, avatar nội bộ và sidebar desktop/mobile. Preview local đã được đối chiếu trực quan ở 1440px với layout dashboard mới.

### Ngày 8 — Admin content management — Hoàn thành

- Search Model + GridView cho SkillActivity.
- ActiveForm tạo/sửa activity theo từng skill.
- Preview, draft/active/archive, duplicate và content hash.
- Admin generate activity qua FastAPI.
- Không ghi đè activity đã có attempt.
- Bulk action bằng POST/CSRF.
- Tạo audit log cho thay đổi nội dung.

Definition of Done: admin tạo, duyệt, xem trước, publish và archive nội dung an toàn.

Đã hoàn thành: thay danh sách activity chỉ đọc bằng `SkillActivitySearch` + GridView có filter course, skill, type, level, topic, source và status; thêm trình biên soạn ActiveForm có trường cấu trúc riêng cho Reading, Listening, Writing và Speaking, không yêu cầu admin sửa raw JSON. Admin có thể tạo/sửa, xem preview theo dạng thẻ người học, publish/archive, duplicate thành draft và bulk publish/archive bằng POST + CSRF.

Luồng generate qua FastAPI có xác nhận rõ ràng, ghi token như request kỹ năng bình thường, luôn lưu nội dung mới ở trạng thái draft và tái sử dụng activity nếu `content_hash` đã tồn tại. Activity đã có attempt không bị ghi đè nội dung: khi sửa, hệ thống giữ nguyên bản cũ và tạo một revision draft mới. Migration `admin_audit_log` ghi admin, action, entity, metadata an toàn và thời gian cho create/update/revision/generate/duplicate/publish/archive.

Đã kiểm tra: migration chạy thành công trên database dev và test; 31 PHP unit test/16.250 assertions; Chrome E2E kiểm tra menu content, GridView, manual create, learner preview, publish, duplicate draft, AI action availability, access control và responsive layout. Generate Gemini thật không chạy trong E2E để không tiêu quota ngoài ý muốn.

### Ngày 9 — Admin learners, progress và AI operations — Hoàn thành

- Nâng cấp User search; ẩn trường nhạy cảm.
- User detail gồm enrollment, progress, skill profile và attempts.
- Attempt/progress GridView + detail.
- Tác vụ rebuild progress có xác nhận/audit.
- Tạo `ai_usage_log` và màn hình latency/error/fallback.
- Cảnh báo lỗi AI/429; kiểm tra kết nối nội bộ.
- Export CSV cho báo cáo cần thiết, giới hạn dữ liệu và quyền.

Definition of Done: admin tra cứu được hành trình học và chẩn đoán được lỗi AI mà không lộ secret.

Đã hoàn thành AI Operations: có `ai_usage_log`, cấu hình model text/TTS, audit đổi model và ngưỡng cảnh báo token theo ngày. FastAPI trả token input/output/thinking/cache/total từ Gemini `usageMetadata`, công bố allowlist model qua capabilities và chỉ nhận model override đã cho phép. Admin có trang lọc 7/30/90 ngày, KPI token/request/error/quota/latency, breakdown theo model/endpoint, nhật ký request đã loại bỏ prompt/answer/secret, kiểm tra kết nối và switch model bằng POST + CSRF.

Đã hoàn thành quản trị learner: danh sách chỉ cho tìm kiếm các trường an toàn và không hiển thị auth key/password hash/reset token; trang chi tiết tổng hợp enrollment, skill profile, progress và attempt. Admin có thể khóa/mở khóa hoặc cấp/thu hồi quyền quản trị bằng POST + CSRF, có xác nhận, chặn tự khóa/tự thu hồi và chặn mất quản trị viên hoạt động cuối cùng; mọi thay đổi được audit.

Đã bổ sung GridView/bộ lọc riêng cho attempt theo learner, skill, level, ngày và khoảng điểm; detail attempt hiển thị answer/feedback cùng AI metadata đã lọc secret. Progress có bộ lọc, cảnh báo tham chiếu activity bất thường và thao tác rebuild từ lịch sử attempt bằng POST có xác nhận/audit. CSV learner, attempt và progress chỉ xuất trường báo cáo an toàn, giới hạn tối đa 10.000 dòng và tiếp tục đi qua quyền admin.

Đã kiểm tra: 37 PHP unit test/16.266 assertions; Chrome E2E kiểm tra learner journey, không lộ trường xác thực/AI secret, khóa rồi mở lại tài khoản, attempt detail, progress GridView, CSV download, rebuild progress, song ngữ VN/EN, cỡ chữ tối thiểu 13px và responsive. Hai trang learner/progress đã được đối chiếu trực quan ở 1440px.

### Ngày 10 — QA, bảo mật, dữ liệu mẫu và bàn giao

- Unit/integration test Python và Yii2.
- E2E smoke test đủ bốn kỹ năng và Admin.
- Test timeout, 429, 5xx, malformed JSON và fallback.
- Test ownership giữa hai user.
- Test CSRF, admin access, POST-only destructive actions và audit.
- Test MIME, duration và size của audio.
- Test responsive ở desktop, laptop và mobile.
- Bổ sung seed đa level tối thiểu cho local demo.
- Viết setup, migration, env, runbook và troubleshooting cho hai source.
- Rà secret, diff, migration rollback và backup trước commit/release.

Definition of Done: bản beta demo được, không mất tiến độ, không lộ key và có hướng dẫn vận hành.

## 9. Quy trình triển khai mỗi chức năng

1. Chốt request/response và ownership rule.
2. Viết migration/model nếu cần.
3. Viết Pydantic/Form Model và validation.
4. Viết service nghiệp vụ và test trước phần UI.
5. Controller chỉ điều phối service.
6. View dùng Yii2 widget/helper, SCSS asset và jQuery.
7. Lưu dữ liệu trong transaction.
8. Test success, invalid input, unauthorized, provider error và reload.
9. Chạy E2E với Gemini thật sau cùng để tiết kiệm quota.
10. Cập nhật nhật ký triển khai và nợ kỹ thuật trong tài liệu này.

## 10. Chiến lược AI và fallback

```text
Gemini request
    → retry giới hạn với backoff cho lỗi tạm thời
    → lỗi chuẩn hóa về Yii2
    → fallback theo kỹ năng
    → lưu metadata/usage an toàn
```

| Kỹ năng | Fallback |
| --- | --- |
| Reading | Activity cache/seed; chấm deterministic |
| Listening | Private audio cache; chỉ gọi Gemini TTS khi cache miss; chấm deterministic |
| Writing | LanguageTool rồi deterministic checker |
| Speaking | Cho lưu transcript nháp; thông báo chấm AI tạm thời chưa khả dụng |

Biện pháp tiết kiệm token:

- Cache activity theo skill/level/topic/content hash.
- Không dùng Gemini để chấm câu hỏi objective.
- Không gửi toàn bộ lịch sử học vào prompt.
- Structured output, giới hạn input/output và version prompt.
- Hint theo yêu cầu, không tự gọi ở mỗi lần gõ.
- Theo dõi usage, latency và fallback trong `ai_usage_log`.

## 11. Bảo mật và quyền riêng tư

- Không commit `.env`, Gemini key hoặc internal bearer key.
- Key từng xuất hiện trong ảnh/chat/log phải được rotate.
- Không gọi Gemini trực tiếp từ browser.
- Mọi activity/attempt/progress phải kiểm tra course enrollment và ownership.
- Backend admin bắt buộc `is_admin`; thao tác thay đổi dùng POST + CSRF.
- Rate limit theo user, endpoint AI và admin generation action.
- Audio giới hạn MIME, dung lượng, thời lượng và tần suất upload.
- Không log secret, audio thô hoặc toàn bộ nội dung nhạy cảm.
- Encode dữ liệu AI trước khi render để chống XSS.
- Audit các thao tác admin quan trọng.

## 12. Ma trận kiểm thử bắt buộc

### FastAPI

- Pydantic request/response validation.
- Gemini JSON hợp lệ, thiếu trường và sai schema.
- Timeout, 429, 500 và retry.
- Prompt version, provider, model và latency metadata.
- Deterministic evaluator không gọi Gemini.
- Internal key đúng/sai/thiếu.

### Yii2 frontend

- Form validation và access control.
- Enrollment/ownership.
- Transaction attempt + progress.
- Reload đúng `current_activity_id`.
- Previous/next không làm sai completed count.
- Tiến độ độc lập giữa các level.
- Feedback rỗng không tạo section thừa.
- AI content được encode.

### Yii2 backend

- Chỉ admin truy cập được.
- Grid filter không lộ trường nhạy cảm.
- Publish/archive/generate dùng POST + CSRF.
- Không sửa/xóa activity lịch sử sai quy tắc.
- Audit log được tạo đúng.
- Dashboard query đúng khoảng thời gian.
- AI health lỗi không làm dashboard crash.

### End-to-end

- Hoàn thành ít nhất một bài mỗi kỹ năng.
- FastAPI tắt hoặc Gemini hết quota nhưng UI không crash.
- User A không xem/sửa attempt của user B.
- Admin xem được dữ liệu tổng hợp nhưng không thấy secret.
- Nút không bị che ở độ phân giải laptop phổ biến.

## 13. Tiêu chí hoàn thành bản beta

Chỉ xem là hoàn thành khi:

- Cả bốn kỹ năng có luồng bắt đầu → làm → chấm → lưu → xem lại.
- Tiến độ theo skill/level không mất khi reload.
- Có dữ liệu local tối thiểu để demo khi Gemini không hoạt động.
- Learner dashboard có lịch sử, điểm yếu và gợi ý học tiếp.
- Admin quản lý được content, user, progress và theo dõi AI.
- Gemini key không xuất hiện trong PHP, JavaScript, Git hoặc response frontend.
- Lỗi AI có fallback/thông báo phù hợp.
- Logic quan trọng có test tự động và E2E checklist.
- Có tài liệu setup, migration, backup và troubleshooting.

## 14. Ngoài phạm vi beta

- Chấm phát âm âm vị chính xác như ELSA.
- Gemini Live realtime production-grade.
- Band score IELTS chính thức.
- RBAC nhiều vai trò và workflow duyệt nội dung nhiều cấp.
- CMS/versioning nội dung nâng cao.
- Object storage/CDN và audio pipeline quy mô lớn.
- Notification, streak và gamification hoàn chỉnh.
- Thanh toán, subscription và commercial quota.
- Load test và multi-instance deployment.

## 15. Nhật ký triển khai

| Ngày | Trạng thái | Nội dung | Nợ kỹ thuật/Vấn đề còn lại |
| --- | --- | --- | --- |
| Ngày 1 | Hoàn thành | Contract/schema; data model; preference A1–C1; Yii AI client; FastAPI capabilities/generation; seed; dashboard 4 skill; lưu vị trí | Cần test Yii2 tự động |
| Ngày 2 | Hoàn thành chức năng | Reading generate/cache/evaluate; jQuery quiz; explanation; transaction; previous/next; reload; local fallback | Seed mới có A1; chưa có automated Yii2 Reading test |
| Ngày 3 | Hoàn thành | Gemini TTS + private persistent cache; jQuery audio player; quiz + dictation; deterministic score; transcript/explanation; attempt/progress; reload/navigation; Chrome E2E; cleanup dry-run an toàn | — |
| Ngày 4 | Hoàn thành | Sentence/paragraph; ActiveForm + jQuery; topic/level/word limit; hint nhiều cấp; rubric/error code; learner error; fallback; progress/reload; Chrome E2E | — |
| Ngày 5 | Hoàn thành | MediaRecorder/consent; transcript xác nhận; Gemini STT; rubric + fluency proxy; fallback; attempt/progress; private audio opt-in; Chrome E2E | Chưa chấm phát âm âm vị; STT chưa realtime |
| Ngày 6 | Hoàn thành | Learner profile; điểm mạnh/yếu; lỗi thường gặp; deterministic recommendation; review queue; lịch sử và attempt detail; ownership; Chrome E2E | Profile được làm mới khi mở dashboard; chưa có notification/streak/gamification |
| Ngày 7 | Hoàn thành | EnglishWithHai admin layout; CSS/JS asset; responsive sidebar; AdminDashboardService + DTO; KPI/charts; recent activity/content; FastAPI health/capabilities; unit + Chrome E2E | — |
| Ngày 8 | Hoàn thành | Search/GridView; ActiveForm theo 4 skill; preview; draft/publish/archive; duplicate; generate AI draft; chống ghi đè bài đã có attempt; bulk POST/CSRF; audit log | Generate Gemini thật không chạy trong E2E để tránh tiêu quota |
| Ngày 9 | Hoàn thành | AI usage/token/model operations; learner journey; attempt/progress filter + detail; khóa/phân quyền; rebuild progress; audit; CSV an toàn | — |
| Ngày 10 | Chưa bắt đầu | QA, bảo mật và bàn giao |  |

## 16. Việc tiếp theo

1. Bắt đầu Ngày 10: chạy QA bảo mật, ownership, timeout/429/5xx/malformed JSON và fallback trên toàn bộ bốn kỹ năng.
2. Kiểm tra migration rollback, backup, secret, MIME/duration/audio và responsive đầy đủ trước bản beta.
3. Hoàn thiện setup, runbook và troubleshooting cho Yii2/FastAPI.
4. Sau mỗi ngày cập nhật bảng trạng thái, kiểm tra cả hai repository, secret, test và file dư.
