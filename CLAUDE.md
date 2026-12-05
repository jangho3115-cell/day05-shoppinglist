# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## 현재 상태

가족용 장보기 목록 웹앱. 2026-12-05 기준으로 1단계(뼈대)와 2단계(기능)를 배포해 확인까지 마쳤다. 3단계(디자인)도 배포했고 실제 휴대폰 확인이 남았다. 4단계(점검)는 실제 휴대폰이 필요한 두 항목을 빼고 통과했다. 배포 주소의 목록에는 실제 사용 데이터가 있을 수 있으니 시험할 때 기존 항목을 건드리지 않는다.

저장소의 모든 파일이 웹에 그대로 공개된다. `PRD.md`와 `CLAUDE.md`도 배포 주소에서 열리므로 비밀 정보를 저장소에 넣지 않는다.

- [PRD.md](PRD.md): 요구사항의 기준. 기능(F1~F4), 입력 규칙, 데이터, 권한, 범위 밖 항목
- [STEPS.md](STEPS.md): 뼈대 → 기능 → 디자인 → 점검 4단계 체크리스트. 단계마다 "다음 단계로 가는 조건"을 확인하고, 끝난 항목은 체크한다

사용자와의 대화와 문서는 한국어로 한다.

## 명령

빌드, 린트, 테스트 도구는 없다. 2026-12-05에 확인했을 때 이 PC의 PATH에 `php`와 `node`가 없었다. 서버 코드는 배포해서 확인하며, 점검 항목은 STEPS.md 4단계를 따른다.

## 구조

`index.html` (HTML·CSS·JS 한 파일) → `api.php` (PHP 8.2) → cafe24 MySQL `shopping` 테이블

- 브라우저는 DB에 직접 접속하지 않는다. `api.php`가 유일한 통로이고 읽기·추가·체크·삭제만 허용한다.
- 로그인이 없다. 주소를 아는 사람은 누구나 네 가지 동작을 할 수 있다.
- `shopping` 테이블이 없으면 `api.php`가 만든다. 이미 있는 테이블의 구조는 `api.php`의 `ALTER TABLE` 코드로 바꾼다 (`CREATE TABLE` 정의만 고쳐서는 바뀌지 않는다).
- 수량 열 `quantity`(1~999)는 2026-12-05에 코드에 추가했고 배포 전이다. 배포하기 전까지 서버와 DB에는 없다.
- 읽기는 `GET`, 변경은 `POST` JSON(`action`: `add`/`check`/`delete`)이다. 모든 성공 응답은 최신 목록 `{"items":[...]}`이고, 화면은 그 목록으로 다시 그린다.
- `POST`는 `Content-Type: application/json`만 받는다.
- DB 접속 정보는 서버가 주입하는 환경변수 `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`(`DB_USERNAME` 아님), `DB_PASSWORD`만 쓴다. `.env`나 코드에 적지 않는다.
- 사용자 입력은 `textContent`로만 화면에 넣고, 빈 값 검사는 화면과 서버 양쪽에서 하며, 쿼리는 prepared statement를 쓴다.

처음 요청에는 RLS·GRANT·publishable key가 있었지만, 2026-12-05에 사용자가 cafe24 DB를 선택하면서 빠졌다 (PRD 6장). Supabase를 쓰지 않는다.

## 배포 (cafe24 커넥터)

- 배포나 변경 도구를 호출하기 전에 프로젝트명과 작업 요약을 알리고 "진행할까요?"로 확인받는다. 조회는 바로 해도 된다.
- 상세 규칙은 커넥터의 `_deployment_guide` 도구로 확인한다.
- 프로젝트 `jangho01-day05-shoppinglist` (공간 `space_01`, free). `source`는 github, PHP + MySQL이다. 주소: https://jangho01-day05-shoppinglist.mycafe24.ai
- 코드는 GitHub `main`에서 가져가므로 `external_repo`의 `repo_update`로 다시 배포한다.
- 배포 상태가 `success`여도 파일이 안 열릴 수 있으니 주소를 직접 확인한다.
- 업데이트 전에 `get_project_status`로 런타임과 `source`(internal/github)를 확인하고 그에 맞는 도구를 쓴다.
- 업데이트하려고 삭제 후 재배포하지 않는다. `force=true`는 데이터가 전부 삭제되므로 경고하고 확인받아야 한다.
- Dockerfile이나 docker-compose는 만들지 않는다.
- 서버에서 파일이 보존되는 경로는 `/app/user_data/`뿐이다.

## 저장소

원격 `origin`: https://github.com/jangho3115-cell/day05-shoppinglist.git (기본 브랜치 `main`)
