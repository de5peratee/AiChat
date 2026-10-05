# Замороженный контракт realtime-событий (TICKET-004).
# Переименование запрещено без согласования backend+frontend. Новое событие = новая строка + версия.
# Каналы приватные, авторизация через gateway POST /broadcasting/auth.

| Версия | Имя события       | Канал                  | Payload полей                                                      |
|--------|-------------------|------------------------|--------------------------------------------------------------------|
| v1     | message.chunk     | private-chat.{chatId}  | { client_message_id: string(uuid), delta: string }                 |
| v1     | message.completed | private-chat.{chatId}  | { message: { id, chat_id, role, content, status } }                |
| v1     | location.changed  | private-chat.{chatId}  | { chat_id: int, from: {id}\|null, to: {id}\|null, location: {...}\|null, reason: string\|null } |
| v1     | chat.summarized   | private-chat.{chatId}  | { chat_id: int, summary: string }                                  |
| v2     | message.operation.updated | private-chat.{chatId} | { operation_id: uuid, chat_id: int, message_id: int\|null, type: regenerate\|fork\|delete, status: queued\|running\|done\|failed, error: string\|null } |

SSE-стриминг токенов (`GET /api/v1/chats/{id}/stream`) дублирует `message.chunk` для однотабного чтения;
WebSocket — для мультитаба и `location.changed`. При реконнекте фронт делает ресинк `GET /chats/{id}`.
