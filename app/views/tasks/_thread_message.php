<?php
/** One chat bubble. Expects: $msg, $chatMyId, $detail, $task, $csrf, $responseAttachments, $eventLocationOptions, $eventBranchScoped */
?>
                        <?php
                            $response = $msg['row'];
                            $isMine = $msg['author_id'] === $chatMyId;
                            $isCreatorSide = $msg['side'] === 'creator';
                            $msgSearch = mb_strtolower($msg['author'] . ' ' . $msg['text'], 'UTF-8');
                            $canEventHere = $response && can('create_events') && $msg['side'] === 'recipient' && $msg['author_id'] === $chatMyId && !$detail['is_creator'];
                            $canUploadHere = $response && $msg['author_id'] === $chatMyId;
                        ?>
                        <div class="chatMsg d-flex mb-3 <?= $isMine ? 'justify-content-start' : 'justify-content-end' ?>" data-search="<?= task_thread_h($msgSearch) ?>" data-kind="<?= task_thread_h($msg['kind']) ?>">
                            <div class="rounded border p-2 <?= $isMine ? 'bg-primary-subtle' : 'bg-light' ?>" style="max-width:88%;min-width:45%">
                                <div class="d-flex justify-content-between flex-wrap gap-2 small text-muted mb-1">
                                    <span>
                                        <strong><?= task_thread_h($msg['author']) ?></strong>
                                        <?php if ($isCreatorSide): ?><span class="badge bg-dark">ثبت‌کننده</span><?php endif; ?>
                                        <?php if ($msg['kind'] === 'question'): ?><span class="badge bg-warning text-dark">سؤال</span><?php elseif ($msg['kind'] === 'report'): ?><span class="badge bg-secondary">گزارش</span><?php endif; ?>
                                    </span>
                                    <span><?= function_exists('jdate') ? task_thread_h(jdate('Y/m/d H:i', strtotime($msg['at']))) : task_thread_h($msg['at']) ?></span>
                                </div>
                                <?php if ($msg['text'] !== ''): ?><div style="white-space:pre-wrap"><?= task_thread_h($msg['text']) ?></div><?php endif; ?>
                                <?php if (!empty($msg['events'])): ?>
                                    <div class="mt-2 small"><strong>ایونت‌های متصل:</strong>
                                        <ul class="mb-1"><?php foreach ($msg['events'] as $linkedEvent): ?><li><a href="<?= BASE_URL ?>events/detail?id=<?= (int)$linkedEvent['event_id'] ?>"><?= task_thread_h($linkedEvent['title']) ?></a> — <?= function_exists('jdate') ? task_thread_h(jdate('Y/m/d H:i', strtotime($linkedEvent['occurred_at']))) : task_thread_h($linkedEvent['occurred_at']) ?>
                                            <?php foreach (($eventAttachments[(int)$linkedEvent['event_id']] ?? []) as $eventFile): ?>
                                                <div class="ms-3">📎 <a href="<?= BASE_URL ?>work-attachments/download?id=<?= (int)$eventFile['id'] ?>"><?= task_thread_h($eventFile['original_name']) ?></a></div>
                                            <?php endforeach; ?></li><?php endforeach; ?></ul>
                                    </div>
                                <?php endif; ?>
                                <?php if ($response && !empty($responseAttachments[(int)$response['id']])): ?>
                                    <div class="mt-2 small"><strong>پیوست‌ها:</strong>
                                        <ul class="mb-1"><?php foreach ($responseAttachments[(int)$response['id']] as $attachment): ?><li><a href="<?= BASE_URL ?>work-attachments/download?id=<?= (int)$attachment['id'] ?>"><?= task_thread_h($attachment['original_name']) ?></a></li><?php endforeach; ?></ul>
                                    </div>
                                <?php endif; ?>
                                <?php if ($canEventHere || $canUploadHere): ?>
                                    <details class="mt-2"><summary class="text-primary small" style="cursor:pointer">افزودن ایونت یا فایل به این پیام</summary>
                                        <?php if (can('create_events') && ((int)$response['submitted_by'] === (int)($_SESSION['user_id'] ?? 0) || $detail['is_creator'])): ?>
                        <details class="mt-3"><summary class="text-primary" style="cursor:pointer">ثبت ایونت مرتبط با این پاسخ</summary>
                            <form class="responseEventForm mt-2">
                                <input type="hidden" name="_csrf_token" value="<?= task_thread_h($csrf) ?>">
                                <input type="hidden" name="task_id" value="<?= (int)$task['id'] ?>">
                                <input type="hidden" name="response_id" value="<?= (int)$response['id'] ?>">
                                <div class="row g-2 mb-2">
                                    <div class="col-md-4">
                                        <label class="form-label small mb-1" for="responseEventContract<?= (int)$response['id'] ?>">قرارداد مرتبط (اختیاری)</label>
                                        <select class="form-select form-select-sm" id="responseEventContract<?= (int)$response['id'] ?>" name="contract_id">
                                            <option value="">بدون اتصال به قرارداد</option>
                                            <?php foreach (($eventContracts ?? []) as $eventContract): ?>
                                                <option value="<?= (int)$eventContract['id'] ?>">
                                                    <?= task_thread_h($eventContract['organization_name']) ?>
                                                    (<?= $eventContract['contract_type'] === 'national' ? 'سراسری' : task_thread_h($eventContract['region_name'] ?? '') ?>)
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small mb-1" for="responseEventRegion<?= (int)$response['id'] ?>">منطقه</label>
                                        <select class="form-select form-select-sm responseEventRegion" id="responseEventRegion<?= (int)$response['id'] ?>" name="region_id">
                                            <option value="">انتخاب منطقه</option>
                                            <?php foreach (($eventLocationOptions['regions'] ?? []) as $eventRegion): ?>
                                                <option value="<?= (int)$eventRegion['id'] ?>"><?= task_thread_h($eventRegion['name']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small mb-1" for="responseEventBranch<?= (int)$response['id'] ?>">شعبه</label>
                                        <select class="form-select form-select-sm responseEventBranch" id="responseEventBranch<?= (int)$response['id'] ?>" name="branch_id" data-branch-scoped="<?= $eventBranchScoped ? '1' : '0' ?>">
                                            <option value="">انتخاب شعبه</option>
                                            <?php foreach (($eventLocationOptions['branches'] ?? []) as $eventBranch): ?>
                                                <option value="<?= (int)$eventBranch['id'] ?>" data-region-id="<?= (int)($eventBranch['region_id'] ?? 0) ?>"><?= task_thread_h($eventBranch['branch_name']) ?><?= !empty($eventBranch['region_name']) ? ' — ' . task_thread_h($eventBranch['region_name']) : '' ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <input class="form-control mb-2" name="event_title" maxlength="200" placeholder="عنوان ایونت" required>
                                <input class="form-control mb-2" type="text" data-jdp data-jdp-target-value-input="#responseEventDateGregorian<?= (int)$response['id'] ?>" data-jdp-target-value-type="gregorian" placeholder="تاریخ و ساعت شمسی" required>
                                <input type="hidden" id="responseEventDateGregorian<?= (int)$response['id'] ?>" name="occurred_at">
                                <input class="form-control mb-2" name="location_text" maxlength="255" placeholder="محل فعالیت">
                                <textarea class="form-control mb-2" name="event_description" rows="2" placeholder="شرح فعالیت"></textarea>
                                <label class="form-label small mb-1" for="responseEventParticipants<?= (int)$response['id'] ?>">افراد مرتبط (اختیاری)</label>
                                <select class="form-select form-select-sm mb-2" id="responseEventParticipants<?= (int)$response['id'] ?>" name="participant_user_ids[]" multiple size="4">
                                    <?php foreach (($eventParticipants ?? []) as $eventPerson): ?>
                                        <option value="<?= (int)$eventPerson['id'] ?>">
                                            <?= task_thread_h($eventPerson['full_name']) ?> — <?= task_thread_h($eventPerson['role_name']) ?> — <?= task_thread_h($eventPerson['branch_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <small class="text-muted d-block mb-2">افراد انتخاب‌شده به‌عنوان مرتبط با این ایونت ثبت می‌شوند؛ ثبت‌کننده نیز به‌صورت خودکار اضافه می‌شود.</small>
                                <label class="form-label small mb-1">پیوست فایل ایونت (اختیاری)</label>
                                <input class="form-control form-control-sm mb-2" type="file" name="attachments[]" multiple>
                                <button class="btn btn-sm btn-outline-success" type="submit">ثبت ایونت و اتصال به پاسخ</button>
                                <span class="text-muted ms-2 responseEventMessage" role="status"></span>
                            </form>
                        </details>
                    <?php endif; ?>
                                        <?php if ((int)$response['submitted_by'] === (int)($_SESSION['user_id'] ?? 0)): ?>
                        <form class="workAttachmentUpload mt-2" enctype="multipart/form-data">
                            <input type="hidden" name="_csrf_token" value="<?= task_thread_h($csrf) ?>">
                            <input type="hidden" name="owner_type" value="task_response">
                            <input type="hidden" name="owner_id" value="<?= (int)$response['id'] ?>">
                            <input class="form-control form-control-sm mb-2" type="file" name="attachments[]" multiple>
                            <button class="btn btn-outline-secondary btn-sm" type="submit">پیوست فایل به پاسخ</button>
                            <span class="text-muted ms-2 uploadMessage" role="status"></span>
                        </form>
                    <?php endif; ?>
                                    </details>
                                <?php endif; ?>
                            </div>
                        </div>
