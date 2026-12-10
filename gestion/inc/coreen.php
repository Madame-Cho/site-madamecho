<?php
/*
 * Madame Cho : espace de gestion. L'écran en coréen pour Youngmi (demande d'Olivier, 06/11/2026).
 * On traduit la page finie, texte par texte : titres, boutons, aides, étapes, messages, dates.
 * Jamais traduits : noms, adresses, gâteaux et leurs tailles, ingrédients, textes des clients, commentaires,
 * emails préparés (ils partent en français), et tout ce qui porte translate="no" (ou est dans textarea, pre, code).
 * Un texte absent du dictionnaire reste en français : rien ne casse. Style : noms courts pour les boutons, 해요체 pour les phrases.
 */
declare(strict_types=1);
namespace MadameCho\Gestion;

const KO_MOIS = ['janvier' => 1, 'janv.' => 1, 'février' => 2, 'févr.' => 2, 'mars' => 3, 'avril' => 4, 'avr.' => 4, 'mai' => 5, 'juin' => 6,
                 'juillet' => 7, 'juil.' => 7, 'août' => 8, 'septembre' => 9, 'sept.' => 9, 'octobre' => 10, 'oct.' => 10,
                 'novembre' => 11, 'nov.' => 11, 'décembre' => 12, 'déc.' => 12];
const KO_JOURS = ['dimanche' => '일요일', 'lundi' => '월요일', 'mardi' => '화요일', 'mercredi' => '수요일', 'jeudi' => '목요일', 'vendredi' => '금요일', 'samedi' => '토요일'];
const KO_JOURS_COURTS = ['dim.' => '일', 'lun.' => '월', 'mar.' => '화', 'mer.' => '수', 'jeu.' => '목', 'ven.' => '금', 'sam.' => '토'];
const KO_MOMENTS = ['matin' => '오전', 'midi' => '점심', 'après-midi' => '오후', 'soir' => '저녁'];
/** Les champs nommés dans l'historique (« Fiche modifiée : nom, ville »). */
const KO_CHAMPS = ['type' => '종류', 'prenom' => '이름', 'nom' => '성', 'societe' => '회사', 'contact' => '담당자', 'email' => '이메일', 'telephone' => '전화',
                   'ville' => '도시', 'canal' => '경로', 'qonto' => 'Qonto', 'lettre_info' => '뉴스레터', 'retrait_date' => '픽업 날짜', 'retrait_moment' => '시간대',
                   'retrait_heure' => '시간', 'mode' => '방식', 'perso' => '맞춤 내용', 'besoin' => '업체 요청', 'lignes' => '케이크', 'prix_final' => '최종 가격',
                   'acompte' => '선금', 'facture' => '청구서', 'moyen' => '결제 수단', 'statut' => '상태', 'fiche_lien' => '시트 링크', 'valide_le' => '확인 날짜',
                   'valide_par' => '확인한 사람', 'emballage' => '포장비', 'tva' => '부가세', 'notes' => '메모', 'recette' => '만드는 법', 'connu' => '알게 된 경로'];
/** Comment le client a connu Madame Cho (CONNU_PAR), dans le bandeau « Changé : … » et la pastille du filtre. */
const KO_CONNU = ['Bouche-à-oreille' => '입소문', 'Google' => '구글', 'Instagram' => '인스타그램', 'Restaurant ou café' => '레스토랑·카페',
                  'QR code' => 'QR 코드', 'Déjà client' => '기존 고객', 'Autre' => '기타', 'non précisé' => '미입력'];
/** Le bouton de l'accueil par lequel une demande du site a commencé (ENVIES de .sources/donnees.py, « origine »). */
const KO_BOUTONS_SITE = ['le bouton « Faire ma demande » des Anniversaires' => '생일 케이크의 « Faire ma demande » 버튼',
                         'le bouton « Faire ma demande » du Number cake' => '넘버 케이크의 « Faire ma demande » 버튼',
                         'le bouton « Parlons de votre événement »' => '이벤트의 « Parlons de votre événement » 버튼',
                         'le bouton « Demander ma bûche » des Bûches de Noël' => '크리스마스 뷔슈의 « Demander ma bûche » 버튼'];

/* ---------- Dictionnaire : un texte français exact | sa traduction ---------- */
function coreen_dico(): array {
    static $d = null;
    if ($d !== null) return $d;
    $d = [];
    foreach (explode("\n", coreen_textes()) as $l) {
        $l = trim($l);
        if ($l === '' || $l[0] === '#' || !str_contains($l, ' | ')) continue;
        [$fr, $ko] = explode(' | ', $l, 2);
        // un bouton cité dans une phrase coréenne : ‘새 주문’ ; un mot français cité garde ses guillemets (« lait »)
        $d[coreen_cle($fr)] = preg_replace('/« ([^»]*\p{Hangul}[^»]*) »/u', '‘$1’', trim($ko)) ?? trim($ko);
    }
    return $d;
}
function coreen_cle(string $s): string {
    return trim(preg_replace('/\s+/u', ' ', str_replace(["\u{00A0}", "\u{202F}"], ' ', $s)) ?? $s);
}

function coreen_textes(): string {
    return <<<'TXT'
# Barre, menus, connexion
Aller au contenu | 본문으로 건너뛰기
Essai en local : aucun email ne part, les données sont fictives. | 로컬 테스트: 이메일은 나가지 않고, 데이터는 가상이에요.
Gestion | 관리
Gestion Madame Cho | Madame Cho 관리
Gestion de Madame Cho | Madame Cho 관리
Aujourd'hui | 오늘
Commandes | 주문
Clients | 고객
Produits | 제품
Statistiques | 통계
Production | 생산
Paramètres | 설정
Plus | 더보기
Menu | 메뉴
Menu principal | 주 메뉴
# Les sections du menu (colonne de gauche sur ordinateur, page Plus sur téléphone, 03/12/2026)
Au quotidien | 일상 업무
Atelier | 작업실
Aide | 도움말
Compte | 계정
Nouvelle commande | 새 주문
Nouvelle | 새 주문
Nouveau | 새 고객
Retour | 뒤로
Connexion | 로그인
Clients, commandes et produits. Accès réservé. | 고객, 주문, 제품 관리. 허락된 사람만 들어올 수 있어요.
Email | 이메일
Mot de passe | 비밀번호
Rester connectée sur cet appareil (30 jours) | 이 기기에서 로그인 유지 (30일)
Se connecter | 로그인
Première connexion ou mot de passe oublié ? | 처음 접속하거나 비밀번호를 잊으셨나요?
Première connexion : choisir mon mot de passe | 처음 접속: 비밀번호 정하기
Première connexion : choisissez d'abord votre mot de passe avec le lien ci-dessous, envoyé à contact@madamecho.com. | 처음 접속이에요. 먼저 아래 링크로 비밀번호를 정하세요. 링크는 contact@madamecho.com으로 보내져요.
Trop d'essais en peu de temps : attendez un quart d'heure, ou choisissez un nouveau mot de passe. | 짧은 시간에 시도가 너무 많았어요. 15분 기다리거나 새 비밀번호를 정하세요.
Email ou mot de passe incorrect. | 이메일 또는 비밀번호가 맞지 않아요.
Choisir mon mot de passe | 비밀번호 정하기
Si cette adresse a un accès, un email vient de partir avec un lien valable une heure. Regardez aussi dans les indésirables. | 이 주소에 접근 권한이 있으면, 1시간 동안 쓸 수 있는 링크를 이메일로 방금 보냈어요. 스팸함도 확인해 보세요.
Retour à la connexion | 로그인으로 돌아가기
Vous recevrez un lien pour choisir votre mot de passe. Pour Madame Cho : contact@madamecho.com. | 비밀번호를 정하는 링크를 보내 드려요. Madame Cho는 contact@madamecho.com이에요.
Recevoir le lien | 링크 받기
Lien expiré | 만료된 링크
Ce lien ne marche plus | 이 링크는 더 이상 쓸 수 없어요
Il a expiré ou a déjà servi. Demandez-en un nouveau : il arrive en une minute. | 기한이 지났거나 이미 사용한 링크예요. 새 링크를 요청하세요. 1분 안에 와요.
Recevoir un nouveau lien | 새 링크 받기
Nouveau mot de passe | 새 비밀번호
Le même, une seconde fois | 새 비밀번호 한 번 더
Enregistrer et entrer | 저장하고 들어가기
Les deux mots de passe ne sont pas identiques. | 두 비밀번호가 같지 않아요.
Le mot de passe est trop long. | 비밀번호가 너무 길어요.
Ce mot de passe est trop facile à deviner. | 이 비밀번호는 너무 쉽게 짐작할 수 있어요.
Votre mot de passe est enregistré. Bienvenue dans la gestion de Madame Cho. | 비밀번호를 저장했어요. Madame Cho 관리에 오신 걸 환영해요.
Afficher le mot de passe | 비밀번호 보기
Afficher les mots de passe | 비밀번호 보기

# Erreurs
Erreur | 오류
Un souci technique | 기술적인 문제
L'action n'a pas pu se faire. Rien n'est perdu : revenez en arrière et réessayez. Si cela recommence, prévenez Olivier en lui disant ce que vous faisiez. | 작업을 끝내지 못했어요. 잃어버린 건 없어요. 뒤로 가서 다시 해 보세요. 또 이러면 무엇을 하던 중이었는지 Olivier에게 알려 주세요.
Revenir à l'accueil | 처음 화면으로
Introuvable | 찾을 수 없음
Commande introuvable | 주문을 찾을 수 없어요
Cette commande n'existe pas. | 이 주문은 없어요.
Si elle vient d'un email du site, l'enregistrement a pu échouer : créez la commande à partir de l'email. | 사이트 이메일로 온 문의라면 저장이 안 됐을 수 있어요. 이메일을 보고 주문을 만드세요.
Les demandes du site ne s'enregistrent pas encore toutes seules : créez la commande à partir de l'email. | 사이트 문의는 아직 자동으로 저장되지 않아요. 이메일을 보고 주문을 만드세요.
Créer la commande | 주문 만들기

# Aujourd'hui
À répondre | 답장 필요
Retraits à venir | 다가오는 픽업
Panier moyen | 평균 주문 금액
Fiche de production | 생산 시트
réponse promise sous 24 h | 24시간 안에 답장 약속
7 prochains jours | 앞으로 7일
Retraits passés à clôturer | 마무리할 지난 픽업
Ces commandes confirmées ont une date de retrait passée : marquez-les remises ou annulées. | 확정된 주문인데 픽업 날짜가 지났어요. 전달 완료 또는 취소로 표시해 주세요.
Problèmes ouverts | 해결 안 된 문제
Demandes à répondre | 답장할 문의
Aucune demande en attente. | 기다리는 문의가 없어요.
Demain | 내일
Retraits des 7 prochains jours | 앞으로 7일 동안의 픽업
Aucun retrait confirmé cette semaine. | 이번 주에 확정된 픽업이 없어요.
Propositions en attente de réponse du client | 고객 답장을 기다리는 견적
Acomptes attendus | 받아야 할 선금
Voir les statistiques | 통계 보기

# Étapes, paiements, canaux, types
Demande reçue | 문의 접수
Commande reçue | 주문 접수
Proposition envoyée | 견적 발송
Proposition | 견적
Confirmée | 확정
Remise | 전달 완료
Sans suite | 진행 안 됨
Annulée | 취소
Pas encore payé | 미결제
Acompte demandé | 선금 요청
Acompte reçu | 선금 받음
Payé | 결제 완료
payé | 결제 완료
Remboursé | 환불
Moyen non noté | 결제 수단 미기록
Carte (Tap to Pay) | 카드 (Tap to Pay)
Virement | 계좌 이체
Espèces | 현금
Autre | 기타
Site | 사이트
QR code | QR 코드
Instagram | 인스타그램
Téléphone | 전화
Marché | 마켓
Sur place | 현장
Restaurant | 레스토랑
Carte | 메뉴
Personnalisée | 맞춤
Personnalisé | 맞춤
Professionnel | 업체
Particulier | 개인
Pro | 업체
Demande pro | 업체 문의
Commande | 주문
Problème | 문제
Le matin, de 9 h à 12 h | 오전 (9시~12시)
À midi, de 12 h à 14 h | 점심 (12시~14시)
L'après-midi, de 14 h à 18 h | 오후 (14시~18시)
Le soir, de 18 h à 19 h | 저녁 (18시~19시)
matin | 오전
midi | 점심
après-midi | 오후
soir | 저녁
Retrait à Meudon | Meudon에서 픽업
Livraison | 배달
Retrait | 픽업
Date de retrait à fixer | 픽업 날짜 미정
Date de livraison à fixer | 배달 날짜 미정
Sans date | 날짜 없음
à convenir | 정할 예정
(sans contenu) | (내용 없음)
Client effacé | 삭제된 고객
À la carte | 메뉴에 있음
Sur demande seulement | 요청 시에만
Retiré | 판매 중단
Actif | 활성
Inactif | 비활성
Effacé | 삭제됨
Effacée | 삭제됨

# Commandes
En cours | 진행 중
À venir | 예정
Terminées | 끝난 주문
Problèmes | 문제
Toutes | 전체
Demandes et commandes, de la demande à la remise | 문의부터 전달까지, 모든 문의와 주문
Chercher | 검색
Nom, référence, facture… | 이름, 주문 번호, 청구서…
Filtrer les commandes | 주문 필터
Aucune commande en cours. | 진행 중인 주문이 없어요.
Aucun retrait confirmé à venir. | 예정된 확정 픽업이 없어요.
Aucun problème ouvert. | 해결 안 된 문제가 없어요.
Aucune commande. | 주문이 없어요.

# Une commande
Prochaine étape : envoyer une proposition | 다음 단계: 견적 보내기
Répondez par écrit : prix TTC, jour et heure du retrait, acompte si personnalisé. | 글로 답장하세요: 부가세 포함 가격, 픽업 날짜와 시간, 맞춤 케이크라면 선금.
Préparer la proposition | 견적 이메일 준비
À relire, puis à envoyer vous-même depuis contact@madamecho.com. | 다시 읽고 contact@madamecho.com에서 직접 보내세요. 고객용이라 프랑스어예요.
Objet : | 제목:
Ouvrir dans ma messagerie | 메일 앱에서 열기
Copier le texte | 텍스트 복사
Pas d'email pour ce client : copiez le texte dans un message. | 이 고객은 이메일이 없어요. 텍스트를 복사해서 메시지로 보내세요.
Retrouver la demande dans Gmail | Gmail에서 문의 찾기
Prix proposé (€ TTC) | 제안 가격 (€, 부가세 포함)
Acompte demandé (€) | 요청할 선금 (€)
Vide s'il n'y en a pas. | 없으면 비워 두세요.
J'ai envoyé la proposition | 견적을 보냈어요
Classer sans suite | 진행 안 됨으로 정리
Le client a accepté ? | 고객이 수락했나요?
Jour du retrait | 픽업 날짜
Heure convenue | 약속한 시간
Prix final (€ TTC) | 최종 가격 (€, 부가세 포함)
Moyen de l'acompte | 선금 결제 수단
Confirmer la commande | 주문 확정
Retrait passé : la commande a été remise ? | 픽업 날짜가 지났어요. 주문을 전달했나요?
Envoyer la confirmation au client | 고객에게 확정 이메일 보내기
Déjà envoyée | 이미 보냈어요
envoyée | 보냄
Modifiez la phrase d'accueil si vous voulez, ajoutez un petit mot, vérifiez l'aperçu, puis envoyez. Le reste vient de la commande : pour le changer, modifiez la commande. | 원하면 인사말을 고치고 짧은 메모를 더한 뒤, 미리보기를 확인하고 보내세요. 나머지는 주문에서 가져와요. 바꾸려면 주문을 수정하세요.
Phrase d'accueil | 인사말
Petit mot (facultatif) | 짧은 메모(선택)
Il s'ajoute sous le récapitulatif. | 주문 요약 아래에 들어가요.
Par exemple : la plaque sera bien prête, à vendredi ! | 예: 플레이트 잘 준비해 둘게요, 금요일에 봬요!
Aperçu du mail (tel que le client le recevra) | 이메일 미리보기(고객이 받는 그대로)
Envoyer à | 보내기:
Renvoyer à | 다시 보내기:
Autre façon : ouvrir dans ma messagerie | 다른 방법: 메일 앱에서 열기
Texte simple, à envoyer vous-même | 일반 텍스트, 직접 보내기
Voir le mail | 이메일 보기
Écrire au client | 고객에게 이메일 쓰기
Écrire un mail au client | 고객에게 이메일 쓰기
Pas encore d'échange avec le client. | 아직 고객과 연락한 내용이 없어요.
Mail du client | 고객 이메일
Ajouter la note | 메모 추가
Confirmation envoyée au client | 고객에게 확정 이메일 보냄
Remise au client | 고객에게 전달
Avis demandé | 리뷰 부탁함
À faire maintenant | 지금 할 일
envoyer la proposition | 견적 보내기
confirmer la commande | 주문 확정하기
envoyer la confirmation au client | 고객에게 확정 이메일 보내기
remettre la commande au client | 고객에게 전달하기
demander un avis | 리뷰 부탁하기
Étapes de la commande | 주문 단계
Confirmation envoyée. Prochaine étape, le jour du retrait : touchez « Commande remise au client » en bas de ce cadre. | 확정 이메일을 보냈어요. 다음 단계: 픽업 날, 이 칸 아래의 ‘고객에게 전달 완료’를 누르세요.
À faire maintenant : envoyer la confirmation au client (ci-dessous). | 지금 할 일: 아래에서 고객에게 확정 이메일 보내기.
Nouveaux messages | 새 메시지
Tous les échanges | 모든 연락
Mails envoyés et reçus, et échanges notés, de toutes ses commandes. Le numéro MC-… ouvre la commande. | 모든 주문에서 주고받은 이메일과 직접 적은 연락이에요. MC-… 번호를 누르면 그 주문이 열려요.
Notes et historique | 메모와 기록
Journal détaillé (étapes, paiements, modifications) | 자세한 기록 (단계, 결제, 수정)
Ce mail était déjà parti il y a moins de 2 minutes : il n'a pas été envoyé une deuxième fois. | 이 이메일은 2분 안에 이미 보냈어요. 다시 보내지 않았어요.
L'email n'est pas parti. Regardez d'abord dans les Échanges ou dans Gmail (Envoyés) s'il est arrivé, puis réessayez, ou utilisez « Autre façon » plus bas. | 이메일이 나가지 않았어요. 먼저 연락 내용이나 Gmail(보낸편지함)에서 나갔는지 확인한 뒤 다시 해 보거나, 아래 ‘다른 방법’을 쓰세요.
L'email n'est pas parti. Regardez d'abord dans les Échanges ou dans Gmail (Envoyés) s'il est arrivé, puis réessayez dans un moment. | 이메일이 나가지 않았어요. 먼저 연락 내용이나 Gmail(보낸편지함)에서 나갔는지 확인한 뒤 잠시 후 다시 해 보세요.
Expéditeur différent du client : à vérifier | 고객과 다른 보낸 사람: 확인하세요
Mail reçu | 받은 이메일
Corbeille | 휴지통
Commandes et fiches supprimées, 30 jours pour les restaurer | 삭제한 주문과 고객 정보, 30일 안에 되살릴 수 있어요
Ce qui a été supprimé reste ici 30 jours, puis s'efface tout seul. | 삭제한 것은 여기에 30일 동안 남아 있다가 저절로 지워져요.
À restaurer | 되살릴 수 있는 것
La corbeille est vide. | 휴지통이 비어 있어요.
Restaurer | 되살리기
Restauré : c'est de nouveau à sa place. | 되살렸어요. 원래 자리로 돌아갔어요.
Cet élément n'est plus dans la corbeille. | 이 항목은 더 이상 휴지통에 없어요.
Cet élément est illisible. | 이 항목을 읽을 수 없어요.
Restaurez d'abord la fiche du client, elle aussi dans la corbeille. | 먼저 고객 정보를 되살려 주세요. 고객 정보도 휴지통에 있어요.
Impossible de la remettre à sa place : écrivez à Olivier. | 원래 자리로 되돌릴 수 없어요. 올리비에에게 알려 주세요.
Fiche client | 고객 정보
La commande et ses échanges vont à la corbeille (Plus › Corbeille) : 30 jours pour la restaurer, puis effacement. D'ici là, elle n'est plus dans les listes, les statistiques ni l'agenda. Pour une vraie commande qui ne se fait pas, utilisez plutôt « Annuler la commande ». Impossible pour une commande facturée, rapprochée avec Qonto ou notée payée. Les mails restent dans Gmail. | 주문과 연락 내용이 휴지통(더보기 › 휴지통)으로 가요. 30일 안에 되살릴 수 있고, 그 뒤에는 지워져요. 그동안 목록, 통계, 일정에는 나오지 않아요. 실제 주문이 취소된 경우에는 ‘주문 취소’를 쓰세요. 청구서가 있거나 Qonto와 대조됐거나 결제됨으로 적힌 주문은 삭제할 수 없어요. 이메일은 Gmail에 남아요.
Possible seulement pour une fiche sans aucune commande. Elle va à la corbeille (Plus › Corbeille) : 30 jours pour la restaurer. | 주문이 하나도 없는 고객 정보만 삭제할 수 있어요. 휴지통(더보기 › 휴지통)으로 가고, 30일 안에 되살릴 수 있어요.
Le texte contient du coréen. Les mails et les notes sont en français : touchez « Corriger mon français » pour le traduire. | 한국어가 들어 있어요. 고객과 기록은 프랑스어로 써요. ‘프랑스어 고치기’를 눌러 프랑스어로 바꿔 주세요.
Supprimer la commande (essai, erreur de saisie) | 주문 삭제 (테스트, 입력 실수)
Supprimer la commande | 주문 삭제
Supprimer la fiche (essai, erreur de saisie) | 고객 정보 삭제 (테스트, 입력 실수)
Supprimer la fiche | 고객 정보 삭제
Tapez SUPPRIMER pour confirmer | 확인하려면 SUPPRIMER를 입력하세요
Pour supprimer, tapez SUPPRIMER en majuscules. | 삭제하려면 대문자로 SUPPRIMER를 입력하세요.
Supprimer définitivement cette commande ? | 이 주문을 완전히 삭제할까요?
Supprimer définitivement cette fiche client ? | 이 고객 정보를 완전히 삭제할까요?
Possible seulement pour une fiche sans aucune commande. Elle disparaît de la gestion. | 주문이 하나도 없는 고객 정보만 삭제할 수 있어요. 관리 시스템에서 사라져요.
La commande et ses échanges disparaissent de la gestion, des statistiques et de l'agenda. Pour une vraie commande qui ne se fait pas, utilisez plutôt « Annuler la commande ». Impossible pour une commande facturée, rapprochée avec Qonto ou notée payée. Les mails restent dans Gmail. | 주문과 연락 내용이 관리 시스템, 통계, 일정에서 사라져요. 실제 주문이 취소된 경우에는 ‘주문 취소’를 쓰세요. 청구서가 있거나 Qonto와 대조됐거나 결제됨으로 적힌 주문은 삭제할 수 없어요. 이메일은 Gmail에 남아요.
Cette commande a une facture, un paiement rapproché ou un paiement reçu : elle reste pour les comptes. Annulez-la plutôt. | 이 주문에는 청구서, 대조된 결제 또는 받은 결제가 있어서 회계를 위해 남겨야 해요. 대신 취소하세요.
Ce client a des commandes : utilisez plutôt « Demande d'effacement ». | 이 고객에게 주문이 있어요. 대신 ‘삭제 요청’을 쓰세요.
Déjà vus | 이미 본 메시지
Mail envoyé depuis Gmail | Gmail에서 보낸 이메일
Mail | 이메일
Voir tout le mail | 이메일 전체 보기
changer le jour ou l'heure en haut | 위에서 날짜나 시간 바꾸기
Commande confirmée | 주문 확정
Merci | 감사 인사
Rappel | 픽업 알림
Rappels à envoyer | 보낼 픽업 알림
Retraits de demain (et ceux d'aujourd'hui sans rappel) : touchez une commande, vérifiez l'aperçu, puis « Envoyer ». Rien ne part tout seul. | 내일 픽업(그리고 알림을 못 보낸 오늘 픽업)이에요. 주문을 누르고 미리보기를 확인한 뒤 ‘보내기’를 누르세요. 저절로 나가는 건 없어요.
Retrait modifié depuis le rappel | 알림 뒤에 픽업이 바뀌었어요
Email (Gmail) | 이메일 (Gmail)
Texte envoyé, si vous l'avez changé (facultatif) | 보낸 문구 (바꿨다면, 선택)
Le jour ou l'heure du retrait a changé depuis le dernier rappel : prévenez le client. | 마지막 알림 뒤에 픽업 날짜나 시간이 바뀌었어요. 고객에게 알려 주세요.
Envoyé autrement (SMS, WhatsApp, téléphone, Gmail) ? Notez-le : | 다른 방법(SMS, WhatsApp, 전화, Gmail)으로 보냈나요? 기록해 주세요:
La commande a changé depuis l'aperçu (jour, heure, montant, paiement ou email) : rien n'est parti. Vérifiez le nouvel aperçu, puis envoyez. | 미리보기 뒤에 주문(날짜, 시간, 금액, 결제, 이메일)이 바뀌었어요. 아무것도 보내지 않았어요. 새 미리보기를 확인하고 보내세요.
SMS ou WhatsApp | SMS 또는 WhatsApp
Envoyer le rappel au client | 고객에게 픽업 알림 보내기
Version courte, pour un SMS ou WhatsApp | SMS나 WhatsApp용 짧은 버전
Envoyé par | 보낸 방법
J'ai envoyé le rappel | 알림을 보냈어요
Pas d'email pour ce client : envoyez la version courte par SMS ou WhatsApp, puis notez-le. | 이 고객은 이메일이 없어요. 짧은 버전을 SMS나 WhatsApp으로 보내고 기록해 주세요.
Rappel envoyé au client. Une copie arrive dans contact@madamecho.com. | 고객에게 픽업 알림을 보냈어요. 사본이 contact@madamecho.com으로 와요.
L'email n'est pas parti. Regardez d'abord dans les Échanges ou dans Gmail (Envoyés) s'il est arrivé, puis réessayez, ou envoyez la version courte par SMS ou WhatsApp. | 이메일이 가지 않았어요. 먼저 연락 내용이나 Gmail(보낸편지함)에 도착했는지 확인한 뒤 다시 해 보거나, 짧은 버전을 SMS나 WhatsApp으로 보내세요.
Rappel noté dans les Échanges. | 픽업 알림을 연락 내용에 기록했어요.
Pas d'email pour ce client, ou la commande n'est pas confirmée avec un jour de retrait. | 이 고객은 이메일이 없거나, 픽업 날짜가 정해진 확정 주문이 아니에요.
La commande n'est pas confirmée. | 확정된 주문이 아니에요.
À faire maintenant : envoyer le rappel au client (le retrait est demain). | 지금 할 일: 고객에게 픽업 알림 보내기 (픽업은 내일이에요).
Objet | 제목
Message | 메시지
Le numéro de commande reste toujours dans l'objet. | 주문 번호는 항상 제목에 남아요.
Email envoyé au client. Une copie arrive dans contact@madamecho.com. | 고객에게 이메일을 보냈어요. 사본이 contact@madamecho.com으로 와요.
L'email n'est pas parti. Réessayez dans un moment. | 이메일이 가지 않았어요. 잠시 뒤에 다시 해 보세요.
Écrivez le message (et vérifiez l'email du client). | 메시지를 쓰세요(고객 이메일도 확인하세요).
Confirmation envoyée au client. Une copie arrive dans contact@madamecho.com. | 고객에게 확정 이메일을 보냈어요. 사본이 contact@madamecho.com으로 와요.
L'email n'est pas parti. Réessayez, ou utilisez « Ouvrir dans ma messagerie » plus bas. | 이메일이 가지 않았어요. 다시 해 보거나 아래 ‘메일 앱에서 열기’를 쓰세요.
Pas d'email pour ce client, ou la commande n'est pas confirmée. | 이 고객의 이메일이 없거나 주문이 확정되지 않았어요.
# Partie 2 des mails aux clients (07/11/2026) : proposition et avis envoyés depuis la gestion, réponses des clients, notes d'échange
Déjà envoyé | 이미 보냈어요
envoyé | 보냄
Modifiez la phrase d'accueil si vous voulez, ajoutez un petit mot, vérifiez l'aperçu, puis envoyez. Le reste vient de la commande. | 원하면 인사말을 고치고 짧은 메모를 더한 뒤, 미리보기를 확인하고 보내세요. 나머지는 주문에서 가져와요.
Par exemple : j'espère que le gâteau vous a plu ! | 예: 케이크가 마음에 드셨길 바라요!
Envoyer la proposition au client | 고객에게 견적 이메일 보내기
Indiquez le prix TTC et l'acompte (si personnalisé), vérifiez le jour et l'heure du retrait dans la commande, puis envoyez. | 부가세 포함 가격과 (맞춤 케이크면) 선금을 적고, 주문의 픽업 날짜와 시간을 확인한 뒤 보내세요.
Vous l'avez envoyée vous-même ? Notez-la : | 직접 보냈나요? 여기에 적어 두세요:
Vous l'avez demandé vous-même ? | 직접 부탁했나요?
Noter un échange (appel, SMS, WhatsApp, de vive voix…) | 연락 내용 적기 (전화, 문자, 왓츠앱, 직접 대화…)
Par | 경로
SMS | 문자
WhatsApp | 왓츠앱
De vive voix | 직접 대화
Elle a appelé : retrait à 16 h plutôt qu'à 15 h… | 예: 전화 옴, 15시 말고 16시에 픽업…
Échange noté. | 연락 내용을 적었어요.
Répondre | 답장하기
Préparer une réponse | 답장 준비하기
Rien ne part avant « Envoyer ». | ‘보내기’를 누르기 전에는 아무것도 보내지 않아요.
Nouvelle réponse | 새 답장
Nouvelles réponses des clients | 고객의 새 답장
Proposition envoyée au client. Une copie arrive dans contact@madamecho.com ; sa réponse arrivera dans les Échanges. | 고객에게 견적을 보냈어요. 사본이 contact@madamecho.com으로 오고, 고객 답장은 ‘고객과의 연락’에 들어와요.
L'email n'est pas parti. Réessayez, ou utilisez « Autre façon » plus bas. | 이메일이 가지 않았어요. 다시 해 보거나 아래 ‘다른 방법’을 쓰세요.
Pas d'email pour ce client, ou la demande n'en est plus là. | 이 고객의 이메일이 없거나 문의가 이미 다음 단계예요.
Il faut une commande remise, l'email du client et le lien d'avis (Paramètres). | 전달 완료된 주문, 고객 이메일, 리뷰 링크(설정)가 필요해요.
Demande d'avis envoyée et notée sur la fiche du client. | 리뷰 부탁 이메일을 보내고 고객 정보에 적었어요.
Réponses des clients | 고객 답장
Réponses des clients (Gmail) | 고객 답장 (Gmail)
Rattacher | 연결하기
Ignorer | 무시하기
Rattacher à la commande | 주문에 연결
Mail ignoré. | 이메일을 무시했어요.
Mail rattaché à la commande. | 이메일을 주문에 연결했어요.
Ajouter à Google Agenda | 구글 캘린더에 추가
Fichier agenda (.ics) | 캘린더 파일 (.ics)
Payé par | 결제 수단
Paiement | 결제
N° de facture Qonto (si facture) | Qonto 청구서 번호 (청구서가 있으면)
Commande remise au client | 고객에게 전달 완료
L'avis est arrivé | 리뷰가 올라왔어요
À proposer à tous les clients, sans tri, sans contrepartie ni note demandée (règles de Google). | 모든 고객에게, 고르지 말고 대가 없이, 별점 요구 없이 부탁하세요 (구글 규칙).
Demander un avis Google | 구글 리뷰 부탁하기
J'ai demandé un avis | 리뷰를 부탁했어요
Rouvrir la demande | 문의 다시 열기
Client | 고객
Nom | 이름
Nom de famille | 성
Prénom | 이름
Ville | 도시
Historique | 기록
Voir la fiche du client | 고객 정보 보기
Corriger le nom ou les coordonnées | 이름이나 연락처 고치기
Quand | 언제
Moment demandé | 요청한 시간대
Où | 장소
Au 4 avenue du Château, 92190 Meudon | 4 avenue du Château, 92190 Meudon
Total indicatif (prix de la carte) | 참고 합계 (메뉴 가격)
Total des lignes | 항목 합계
Offre Duo de bûches | 뷔슈 듀오 할인
Montant avant ce changement | 변경 전 금액
Gâteaux au prix à l'unité | 케이크 정가 합계
aucune | 없음
Total des gâteaux | 케이크 합계
Prix final fixé | 정한 최종 가격
Montant de la commande | 주문 금액
Le montant s'affiche ici dès qu'un gâteau est choisi. | 케이크를 고르면 여기에 금액이 나와요.
Le prix final ne suit pas le total des gâteaux : le client paie le prix final. Changez-le, ou videz-le pour reprendre le total. | 최종 가격은 케이크 합계를 따라 바뀌지 않아요. 고객은 최종 가격을 내요. 최종 가격을 고치거나, 비워서 합계를 다시 쓰세요.
L'offre Duo ne s'applique plus : il faut deux bûches. | 듀오 할인이 더 이상 적용되지 않아요. 뷔슈가 두 개 있어야 해요.
L'offre Duo change avec les bûches de la commande. | 주문의 뷔슈가 바뀌어서 듀오 할인도 바뀌어요.
Commande passée avant l'offre Duo : son prix ne change pas tout seul. Pour accorder l'offre, écrivez le prix final. | 듀오 할인 전에 받은 주문이라 가격이 저절로 바뀌지 않아요. 할인을 해 주려면 최종 가격을 적으세요.
Cette commande est déjà payée : la différence est à voir avec le client. | 이미 결제된 주문이에요. 차액은 고객과 정해야 해요.
(dans le total des gâteaux, pas dans le prix final que vous avez fixé) | (케이크 합계에는 들어 있고, 정한 최종 가격에는 들어 있지 않아요)
Total indicatif | 참고 합계
Gâteau personnalisé | 맞춤 케이크
Demande d'un professionnel | 업체 요청
Aucun gâteau noté. | 적힌 케이크가 없어요.
Contenu | 내용
Modifier la commande | 주문 수정
Montant et paiement | 금액과 결제
Prix final | 최종 가격
Acompte | 선금
Reste à payer | 남은 금액
Facture Qonto | Qonto 청구서
Modifier le paiement | 결제 수정
Moyen | 결제 수단
Acompte (€) | 선금 (€)
N° de facture Qonto | Qonto 청구서 번호
Enregistrer | 저장
Problème signalé. | 신고된 문제예요.
Comment il a été résolu | 어떻게 해결했나요
Marquer résolu | 해결됨으로 표시
Commentaires et historique | 메모와 기록
Ajouter un commentaire | 메모 추가
Utile et factuel. Jamais d'information de santé : pour une allergie, notez seulement l'ingrédient à éviter. | 쓸모 있고 사실대로 적어요. 건강 정보는 적지 마세요. 알레르기는 피해야 할 재료만 적어요.
Ajouter | 추가
Rien pour l'instant. | 아직 아무것도 없어요.
Autres actions | 다른 작업
Signaler un problème | 문제 신고
Le problème | 문제 내용
Retard, réclamation, paiement… Allergie ou malaise d'un client : prévenez Youngmi tout de suite, sans détail médical. | 지연, 불만, 결제… 고객의 알레르기나 몸이 안 좋았던 일은 바로 Youngmi에게 알려 주세요. 의료 정보는 적지 마세요.
Signaler | 신고
Annuler la commande | 주문 취소
Annulée par | 취소한 쪽
le client | 고객
Motif (facultatif) | 이유 (선택)
L'acompte | 선금
Je décide plus tard | 나중에 정할게요
Reste acquis (moins de 24 h avant) | 돌려주지 않음 (24시간 이내 취소)
Est remboursé | 환불함
Annuler cette commande ? | 이 주문을 취소할까요?
Changer l'étape à la main | 단계 직접 바꾸기
Étape | 단계
Précision (facultatif) | 설명 (선택)
Changer | 바꾸기
Faire une copie (client régulier) | 복사해서 새 주문 (단골 고객)
Personnalisé : | 맞춤:
Pro : | 업체:

# Nouvelle commande, modifier une commande
Demande reçue hors du site, ou vente déjà faite | 사이트 밖에서 받은 문의 또는 이미 한 판매
Client déjà connu | 기존 고객
Tapez un nom ou CL-… | 이름이나 CL-… 입력
Ou un nouveau client | 또는 새 고객
Type | 종류
Entreprise ou restaurant | 회사 또는 레스토랑
La demande | 문의
Reçue par | 접수 경로
Référence MC-… si elle existe | 주문 번호 MC-… (있으면)
Les gâteaux | 케이크
— Choisir un gâteau — | — 케이크 선택 —
Gâteau | 케이크
Quantité | 수량
Plaque en chocolat | 초콜릿 플레이트
Prénom, message (gâteaux entiers) | 이름, 메시지 (홀케이크)
Une ligne de plus | 한 줄 더
Personnes, saveurs, couleurs, décor. Allergie : l'ingrédient à éviter, sans info de santé. | 인원수, 맛, 색, 장식. 알레르기는 피해야 할 재료만, 건강 정보 없이 적어요.
Le retrait | 픽업
Jour | 날짜
Moment | 시간대
Mode | 방식
Montant | 금액
Vide : le prix de la carte. | 비워 두면 메뉴 가격이에요.
Où en est-elle ? | 지금 어느 단계예요?
Demande reçue, à répondre | 문의 접수, 답장 필요
Proposition déjà envoyée | 견적 이미 보냄
Déjà confirmée | 이미 확정
Déjà remise (vente faite) | 이미 전달 (판매 완료)
Commentaire (facultatif) | 메모 (선택)
Enregistrer les changements | 변경 내용 저장
Ajoutez au moins un gâteau, ou décrivez la demande. | 케이크를 하나 이상 넣거나 문의 내용을 적어 주세요.
Choisissez un client existant, ou indiquez au moins le nom du nouveau client. | 기존 고객을 고르거나, 새 고객의 이름이라도 적어 주세요.
L'email du client n'est pas valide. | 고객 이메일 주소가 올바르지 않아요.

# Fiche de production
Commandes confirmées, à imprimer pour l'atelier | 확정된 주문, 작업실에서 쓸 인쇄용
Imprimer | 인쇄
À partir du | 시작 날짜
Sur | 기간
Ce jour | 이날만
2 jours | 2일
7 jours | 7일
Afficher | 보기
Aucune commande confirmée sur cette période. | 이 기간에 확정된 주문이 없어요.
À préparer en tout | 준비할 전체 수량

# Clients
Particuliers | 개인
Professionnels | 업체
Tous | 전체
Avec les effacés | 삭제된 고객 포함
Nom, email, téléphone, ville, CL-… | 이름, 이메일, 전화, 도시, CL-…
Filtrer les clients | 고객 필터
Aucun client pour l'instant : ils arrivent avec les demandes du site, ou par « Nouveau ». | 아직 고객이 없어요. 사이트 문의와 함께 들어오거나 « 새 고객 »으로 추가해요.
Avis reçu | 리뷰 받음
Avis demandé | 리뷰 요청함
Pas encore de commande remise | 아직 전달한 주문이 없어요
Commandes remises | 전달 완료 주문
Total | 합계
TTC | 부가세 포함
Dernière commande | 최근 주문
Coordonnées | 연락처
Entreprise | 회사
Contact | 담당자
Premier contact | 첫 연락
Dernier échange | 최근 연락
Dans Qonto | Qonto 등록
Oui | 예
Modifier | 수정
Avis Google | 구글 리뷰
On propose un avis après une commande remise, à tous les clients de la même façon. | 리뷰는 주문을 전달한 뒤 모든 고객에게 똑같이 부탁해요.
Goûts, habitudes, retrait préféré… Allergie : l'ingrédient à éviter, sans info de santé. | 취향, 습관, 선호하는 픽업… 알레르기는 피해야 할 재료만, 건강 정보 없이 적어요.
Fiche et droits du client | 고객 정보와 권리
Fusionner un doublon | 중복 고객 합치기
Numéro de l'autre fiche (elle sera vidée) | 다른 고객 번호 (그쪽 정보는 비워져요)
Fusionner | 합치기
Fusionner l'autre fiche dans celle-ci ? Ses commandes passent ici. | 다른 고객 정보를 여기에 합칠까요? 그 고객의 주문이 이쪽으로 옮겨져요.
Doublon possible | 중복 가능성
Une autre fiche ressemble à celle-ci. Si c'est la même personne, fusionnez : on garde la fiche la plus ancienne, avec toutes les commandes. Rien n'est fusionné tout seul. | 이 고객과 비슷한 고객 정보가 있어요. 같은 사람이면 합치세요. 더 오래된 고객 정보를 남기고 주문을 모두 옮겨요. 저절로 합쳐지지는 않아요.
Fusionner les deux fiches | 두 고객 정보 합치기
Ce n'est pas la même personne | 같은 사람이 아니에요
Cette autre fiche n'existe plus. | 그 고객 정보는 이제 없어요.
Noté : ces deux fiches ne seront plus signalées comme doublon. | 저장했어요. 이 두 고객 정보는 더 이상 중복으로 표시하지 않아요.
Gamme pro | 업체용 제품
Gamme pro (restaurants) | 업체용 제품 (레스토랑)
Ajouter un produit à la gamme pro | 업체용 제품 추가
Ajouté à la gamme pro. | 업체용 제품에 추가했어요.
Gamme pro enregistrée. | 업체용 제품을 저장했어요.
Indiquez le nom et le prix HT (par exemple 3,50). | 이름과 부가세 별도 가격을 적어 주세요 (예: 3,50).
Pas encore de produit pro : ajoutez-les, ou importez le catalogue de Qonto Facturation. | 아직 업체용 제품이 없어요. 직접 추가하거나 Qonto Facturation의 제품 목록을 가져오세요.
Prix HT, comme dans Qonto. Jamais affichés sur le site. | Qonto처럼 부가세 별도 가격이에요. 사이트에는 절대 나오지 않아요.
Nom (comme dans Qonto) | 이름 (Qonto와 똑같이)
Prix HT (€) | 부가세 별도 가격 (€)
Vendu | 판매 단위
Dans la gamme | 판매 여부
restaurants, prix HT | 레스토랑용, 부가세 별도 가격
Modifier le prix, l'unité ou la TVA | 가격, 판매 단위, 부가세 수정
Le prix doit rester le même que dans Qonto Facturation. Un changement vaut pour les prochaines livraisons ; celles déjà notées gardent leur prix. | 가격은 Qonto Facturation과 같아야 해요. 바꾸면 다음 배달부터 적용되고, 이미 적은 배달은 원래 가격 그대로예요.
Pour une unité vendue, en g, ml ou pièces. | 판매 단위 1개 기준, g, ml 또는 개 단위예요.
À donner au restaurant avec la livraison : il doit pouvoir les indiquer à ses clients. C'est Youngmi qui tranche un doute (R-39). | 배달할 때 레스토랑에 알려 주세요. 레스토랑은 손님에게 알릴 수 있어야 해요. 애매하면 Youngmi가 정해요 (R-39).
Recette | 레시피
Aucune livraison en 12 mois | 최근 12개월 배달 없음
Nouvelle livraison | 새 배달
Les produits | 제품
— Choisir un produit — | — 제품 선택 —
Autre commande | 다른 주문
La livraison | 배달
Le jour | 날짜
À livrer | 배달 예정
Déjà livrée | 이미 배달함
Enregistrer la livraison | 배달 저장
Livraison enregistrée. | 배달을 저장했어요.
prix HT de la gamme pro, facturés en fin de mois | 업체용 제품의 부가세 별도 가격, 월말 청구
Vide : le total des gâteaux. | 비워 두면 케이크 합계로 해요.
Livraison passée : elle a été faite ? | 배달 날짜가 지났어요. 배달했나요?
Pas de paiement à la livraison : le restaurant paie la facture Qonto du mois. | 배달할 때는 결제하지 않아요. 레스토랑은 월말 Qonto 청구서로 결제해요.
Livrée | 배달 완료
Livraison notée : elle est dans le relevé du mois du restaurant. | 배달을 적었어요. 레스토랑의 월별 내역서에 들어가요.
Pas encore facturée. | 아직 청구 안 함.
Pas encore facturé. | 아직 청구 안 함.
pas encore facturé | 아직 청구 안 함
facturé en partie | 일부 청구함
livraison, facture du mois | 배달, 월말 청구
Total HT | 합계 (부가세 별도)
Total TTC | 합계 (부가세 포함)
Total TTC (TVA comprise) | 합계 (부가세 포함)
Relevés du mois | 월별 내역서
Une livraison = une commande. Le relevé du mois sert à faire la facture Qonto. | 배달 1건이 주문 1건이에요. 월별 내역서로 Qonto 청구서를 만들어요.
À facturer | 청구 전
Facturé | 청구함
Livraisons | 배달
Produit | 제품
À recopier dans la facture Qonto | Qonto 청구서에 옮겨 적기
Les prix HT viennent de la gamme pro (Produits). La TVA est calculée sur le total HT, comme dans Qonto : la facture doit arriver au même total TTC, sinon un prix a changé. | 부가세 별도 가격은 업체용 제품(제품 메뉴)에서 가져와요. 부가세는 Qonto처럼 부가세 별도 합계로 계산해요. 청구서의 부가세 포함 합계가 같아야 해요. 다르면 가격이 바뀐 거예요.
Facture et paiement | 청구서와 결제
Numéro de la facture Qonto | Qonto 청구서 번호
Facture payée | 청구서 결제됨
Notez ici le numéro de la facture Qonto. Cochez « Facture payée » quand le virement arrive. | Qonto 청구서 번호를 여기에 적으세요. 이체가 들어오면 ‘청구서 결제됨’에 체크하세요.
Aucune livraison ce mois-là. | 그달에는 배달이 없어요.
Payée par | 결제 수단
Relevés à facturer | 청구할 내역서
Noter le paiement | 결제 적기
Rien à changer : c'était déjà noté. | 바꿀 게 없어요. 이미 적혀 있어요.
Rien à facturer ce mois-ci. | 이번 달은 청구할 게 없어요.
Toutes les livraisons livrées de ce mois ont déjà une facture : pour corriger un numéro, ouvrez la livraison. | 이번 달 배달 완료 건에는 이미 청구서가 다 있어요. 번호를 고치려면 해당 배달을 여세요.
Marge sur les matières et l'emballage seulement : le travail, l'énergie, les pertes et les charges ne sont pas comptés. | 재료와 포장만 계산한 마진이에요. 인건비, 에너지, 손실, 고정비는 포함되지 않아요.
Restaurants livrés le mois dernier ou avant : faites la facture dans Qonto à partir du relevé, puis notez son numéro. | 지난달이나 그 전에 배달한 레스토랑이에요. 내역서를 보고 Qonto에서 청구서를 만든 뒤 번호를 적으세요.
Indiquez le numéro de la facture Qonto, ou cochez « Facture payée ». | Qonto 청구서 번호를 적거나 « 청구서 결제됨 »에 체크하세요.
Demande d'accès à ses données | 개인정보 열람 요청
Tout ce que la gestion garde sur lui, à lui envoyer depuis contact@ sous un mois. | 관리 화면에 있는 이 고객의 정보 전부예요. 한 달 안에 contact@에서 보내세요.
Télécharger ses données | 고객 정보 다운로드
Demande d'effacement | 삭제 요청
Nom, coordonnées, notes et demandes sont effacés tout de suite. Montants et dates restent, anonymes. Les factures Qonto ne changent pas (gardées 10 ans). | 이름, 연락처, 메모, 문의 내용은 바로 삭제돼요. 금액과 날짜는 익명으로 남아요. Qonto 청구서는 그대로예요 (10년 보관).
Motif | 이유
Tapez EFFACER pour confirmer | 확인하려면 EFFACER를 입력하세요
Effacer ses données | 고객 정보 삭제
Marquer inactif (ne commande plus) | 비활성으로 표시 (더 이상 주문하지 않음)
Réactiver | 다시 활성화
Nouveau client | 새 고객
Seulement ce qui sert à préparer et remettre les commandes | 주문을 준비하고 전달하는 데 필요한 정보만
Entreprise ou restaurant (professionnels) | 회사 또는 레스토랑 (업체)
Personne à contacter (professionnels) | 담당자 (업체)
Premier contact par | 첫 연락 경로
Nom du client dans Qonto (s'il a une facture) | Qonto의 고객 이름 (청구서가 있으면)
Ni date de naissance, ni adresse inutile, ni info de santé. | 생년월일, 필요 없는 주소, 건강 정보는 적지 마세요.
Créer le client | 고객 만들기
Indiquez au moins un nom ou une entreprise. | 이름이나 회사 이름을 적어 주세요.
L'email n'est pas valide. | 이메일 주소가 올바르지 않아요.
Lettre d'information | 뉴스레터

# Produits et ingrédients
La carte du site, avec les recettes, les coûts et les ventes | 사이트 메뉴: 레시피, 원가, 판매
Ingrédients | 재료
Ingrédient | 재료
Recette à saisir | 레시피 입력 필요
Fiche à valider par Youngmi | Youngmi 확인 필요
Aucune vente remise en 12 mois | 최근 12개월 판매 없음
La carte du site n'est pas encore chargée. | 사이트 메뉴를 아직 불러오지 못했어요.
Gâteaux, prix et textes se changent sur le site, pas ici. | 케이크, 가격, 설명은 여기가 아니라 사이트에서 바꿔요.
Voir sur le site | 사이트에서 보기
Sur le site | 사이트에 보이는 내용
Présentation | 소개
Composition | 구성
Allergènes | 알레르기 유발 성분
Conservation | 보관
À commander | 주문 기한
Textes et prix du site : pour les changer, demandez une modification du site. | 사이트의 설명과 가격이에요. 바꾸려면 사이트 수정을 요청하세요.
D'après la recette : | 레시피 기준:
aucun allergène | 알레르기 유발 성분 없음
La recette et le site disent la même chose. | 레시피와 사이트 내용이 같아요.
Recettes, coûts et marges | 레시피, 원가, 마진
Pour un gâteau entier de chaque taille, en g, ml ou pièces. | 크기별 홀케이크 1개 기준, g, ml 또는 개 단위예요.
Pour une pièce de chaque parfum, en g, ml ou pièces. | 맛별 1개 기준, g, ml 또는 개 단위예요.
recette vide | 레시피 없음
Coût | 원가
Actions | 작업
prix ? | 가격 ?
Note | 메모
OK | 확인
Retirer | 빼기
Coût matières | 재료비
Prix TTC | 가격 (부가세 포함)
Prix HT | 가격 (부가세 별도)
Marge sur matières | 재료 마진
Coefficient | 배수
prix HT ÷ coût | 부가세 별도 가격 ÷ 원가
— Ingrédient — | — 재료 —
+ Nouvel ingrédient… | + 새 재료…
Nom du nouvel ingrédient | 새 재료 이름
Compté en | 단위
pièce | 개
Prix (€ le kg, le litre ou la pièce) | 가격 (€, kg·리터·개당)
Note (facultatif) | 메모 (선택)
pour la crème, pour le décor… | 크림용, 장식용…
Ajouter à la recette | 레시피에 추가
Copier une recette | 레시피 복사
Depuis | 원본
Vers (remplace sa recette) | 대상 (대상의 레시피를 덮어써요)
Pour passer d'un diamètre à un autre, multipliez par le rapport des surfaces : de 16 à 20 cm, (20 ÷ 16)² = 1,56. | 지름을 바꿀 때는 면적 비율을 곱하세요. 16 cm에서 20 cm로: (20 ÷ 16)² = 1,56.
Multiplie toutes les quantités. | 모든 수량에 곱해요.
Copier | 복사
Remplacer la recette de destination ? | 대상 레시피를 덮어쓸까요?
Sur la carte | 메뉴 상태
TVA | 부가세
5,5 % (à emporter, consommation différée) | 5,5 % (포장, 나중에 먹는 경우)
10 % (à consommer sur place) | 10 % (매장에서 먹는 경우)
Lien de la fiche technique (dossier 10 du Drive) | 제품 시트 링크 (Drive 10번 폴더)
Fiche validée par Youngmi le | Youngmi 확인 날짜
Validée par | 확인한 사람
Coût de l'emballage (€ par gâteau ou par pièce) | 포장비 (€, 케이크 또는 1개당)
Méthode (étapes, cuissons, montage) | 만드는 법 (단계, 굽기, 조립)
Notes | 메모
Fournisseurs, astuces, ce qui a changé… | 공급업체, 요령, 바뀐 점…
Enregistrer la fiche | 시트 저장
Fiche technique | 제품 시트
Ouvrir la fiche technique | 제품 시트 열기
Ventes des 12 derniers mois | 최근 12개월 판매
Voir les commandes | 주문 보기
Aucune commande remise. | 전달한 주문이 없어요.
Prix | 가격
la pièce | / 개
le kg | / kg
le litre | / L
Cacher les ingrédients retirés | 사용 중단한 재료 숨기기
Voir aussi les ingrédients retirés | 사용 중단한 재료도 보기
Aucun ingrédient : ajoutez le premier ci-dessous, ou directement depuis la recette d'un produit. | 재료가 없어요. 아래에서 첫 재료를 추가하거나, 제품 레시피에서 바로 추가하세요.
Nouvel ingrédient | 새 재료
Grammes pour le sec, millilitres pour les liquides, pièces pour les œufs, gousses, boîtes… | 가루 같은 건 g, 액체는 ml, 달걀·바닐라 깍지·통 같은 건 개
Prix d'achat TTC (€ le kg, le litre ou la pièce) | 구입 가격 (€, 부가세 포함, kg·리터·개당)
Allergènes que contient cet ingrédient | 이 재료에 든 알레르기 유발 성분
Fournisseur | 공급업체
Où et comment l'acheter | 어디서 어떻게 사는지
Marque, référence, étiquette (allergènes)… | 브랜드, 제품 번호, 라벨 (알레르기)…
Prix à indiquer | 가격 입력 필요
Utilisé dans | 사용하는 제품
Dans aucune recette. | 어떤 레시피에도 없어요.
Retiré (plus acheté) | 사용 중단 (더 이상 사지 않음)
Recette | 레시피

# Statistiques
Depuis le début de la gestion · montants TTC des commandes remises | 관리 시작부터 · 전달한 주문의 부가세 포함 금액
Ventes | 판매
Site internet | 웹사이트
Chiffre d'affaires | 매출
TTC, 24 derniers mois | 부가세 포함, 최근 24개월
Demandes abouties | 성사된 문의
des demandes closes | 마감된 문의 중
Réponse aux demandes du site | 사이트 문의 답장 시간
moins d'1 h | 1시간 미만
médiane | 중앙값
Clients fidèles | 단골 고객
au moins 2 commandes remises | 전달한 주문 2건 이상
Chiffre d'affaires par mois | 월별 매출
Chiffre d'affaires des 12 derniers mois | 최근 12개월 매출
Le tableau | 표
Mois | 월
Panier | 평균 금액
Pas encore de commande remise. | 아직 전달한 주문이 없어요.
D'où viennent les commandes | 주문이 들어온 경로
Comment les clients ont connu Madame Cho | 고객이 Madame Cho를 알게 된 경로
Réponse | 답변
Seulement les commandes où c'est précisé : la réponse du client sur le site, ou ce que vous notez dans « Modifier la commande ». | 경로가 적힌 주문만 세요: 고객이 사이트에서 고른 답변, 또는 « 주문 수정 »에서 직접 적은 내용이에요.
Pas encore de réponse. Le formulaire du site pose la question, et vous pouvez la noter dans « Modifier la commande ». | 아직 답변이 없어요. 사이트 문의 양식에서 물어보고, « 주문 수정 »에서 직접 적을 수도 있어요.
Vous a connue par | 알게 된 경로
Non précisé | 미입력
Bouche-à-oreille | 입소문
Google | 구글
Restaurant ou café | 레스토랑·카페
Déjà client | 기존 고객
Canal | 경로
Demandes | 문의
Remises | 전달
Abouties | 성사율
Gâteaux vendus | 판매한 케이크
Montant TTC | 금액 (부가세 포함)
Les gâteaux personnalisés et les commandes professionnelles sans ligne de la carte ne sont comptés que dans le chiffre d'affaires. | 맞춤 케이크와 메뉴 항목이 없는 업체 주문은 매출에만 들어가요.
Où en sont les demandes | 문의 진행 상황
Exporter | 내보내기
Pour un tableur, sans email ni téléphone. Contient des noms de clients : à ranger dans le Drive de Madame Cho. | 스프레드시트용 (이메일, 전화번호 제외). 고객 이름이 있으니 Madame Cho의 Drive에만 보관하세요.
Commandes (CSV) | 주문 (CSV)
Clients (CSV) | 고객 (CSV)
Depuis le début · particuliers en TTC, pros en HT | 처음부터 · 개인은 부가세 포함, 업체는 부가세 별도
Chiffre d'affaires total | 총매출
HT, tous clients | 부가세 별도, 전체 고객
Particuliers, TTC | 개인, 부가세 포함
Professionnels, HT | 업체, 부가세 별도
Panier moyen, particuliers | 개인 평균 주문 금액
TTC, par commande remise | 부가세 포함, 전달한 주문 1건당
Livraison moyenne, professionnels | 업체 평균 배달 금액
HT, par livraison remise | 부가세 별도, 배달 1건당
Demandes abouties, particuliers | 성사된 문의 (개인)
particuliers, 2 commandes ou plus | 개인 고객, 주문 2건 이상
Particuliers : chiffre d'affaires TTC des 12 derniers mois | 개인: 최근 12개월 매출 (부가세 포함)
Professionnels : chiffre d'affaires HT des 12 derniers mois | 업체: 최근 12개월 매출 (부가세 별도)
Total, HT | 합계, 부가세 별도
Total, TTC | 합계, 부가세 포함
Particuliers, HT | 개인, 부가세 별도
Professionnels, TTC | 업체, 부가세 포함
TTC, tous clients | 부가세 포함, 전체 고객
Depuis le début · montants HT | 처음부터 · 부가세 별도 금액
Depuis le début · montants TTC | 처음부터 · 부가세 포함 금액
Montants | 금액
Commandes remises, depuis le début, montants HT. | 처음부터 전달 완료된 주문, 부가세 별도 금액이에요.
Commandes remises, depuis le début, montants TTC. | 처음부터 전달 완료된 주문, 부가세 포함 금액이에요.
Gâteaux personnalisés hors carte, remises et régularisations : comptés seulement dans le chiffre d'affaires. | 메뉴에 없는 맞춤 케이크, 할인, 정산 조정은 매출에만 들어가요.
Dernières reprises | 최근 가져오기
Aucune reprise pour l'instant. | 아직 가져오기가 없어요.
Réussie | 성공
Réussie, à revoir | 성공, 확인 필요
Échouée | 실패
Le panier est celui des particuliers ; le total additionne les deux groupes, hors taxes. | 평균 금액은 개인 주문만 계산해요. 합계는 두 그룹을 더한 부가세 별도 금액이에요.
Gâteaux vendus aux particuliers | 개인에게 판매한 케이크
Gamme livrée aux professionnels | 업체에 배달한 제품
Montant HT | 금액 (부가세 별도)
Gâteaux personnalisés hors carte : comptés seulement dans le chiffre d'affaires. | 메뉴에 없는 맞춤 케이크는 매출에만 들어가요.
Filtre | 필터
Retirer le filtre | 필터 지우기
Aucune commande avec ce filtre. | 이 필터에 맞는 주문이 없어요.
30 derniers jours, d'après Matomo | 최근 30일, Matomo 기준
Actualiser | 새로고침
Ouvrir Matomo | Matomo 열기
Les visites du site | 사이트 방문
Remplacer la clé dans Paramètres | 설정에서 키 바꾸기
Réessayez dans quelques minutes. | 몇 분 뒤에 다시 해 보세요.
Visites aujourd'hui | 오늘 방문
depuis minuit | 자정부터
Visites sur 7 jours | 최근 7일 방문
Visites sur 30 jours | 최근 30일 방문
Demandes envoyées | 사이트 문의
30 derniers jours | 최근 30일
Temps moyen | 평균 체류 시간
par visite, 30 jours | 방문당, 30일
Visites d'une seule page | 한 페이지만 본 방문
repartent sans voir d'autre page | 다른 페이지를 보지 않고 나감
Visites par jour | 일별 방문
Visites par jour, 30 derniers jours | 최근 30일 일별 방문
Les dates sous le graphique sont des lundis. | 그래프 아래 날짜는 월요일이에요.
Pas encore de visite sur les 30 derniers jours. | 최근 30일 동안 방문이 없어요.
Pas encore de visite sur cette période. | 이 기간에는 방문이 없어요.
D'où viennent les visiteurs | 방문자가 들어온 경로
Origine | 경로
Visites | 방문
Part | 비율
Moteurs de recherche | 검색 엔진
Réseaux sociaux | 소셜 미디어
Sites web | 다른 웹사이트
Entrées directes | 직접 방문
Campagnes | 캠페인
QR code sur les emballages | 포장 QR 코드
Scans sur 7 jours | 최근 7일 스캔
Scans sur 30 jours | 최근 30일 스캔
Demandes reçues par le QR code | QR 코드로 받은 문의
dans la gestion, 30 jours | 관리 기준, 최근 30일
Pas encore de scan sur les 30 derniers jours. | 최근 30일 동안 스캔이 없어요.
Demandes envoyées par le formulaire du site après un scan. | 스캔 후 사이트 문의 양식으로 보낸 문의예요.
Chaque scan passe par madamecho.com/qr (campagne Matomo « qr-code »). | 스캔은 모두 madamecho.com/qr을 거쳐요 (Matomo 캠페인 « qr-code »).
Assistants IA | AI 어시스턴트
Pages les plus vues | 많이 본 페이지
Page | 페이지
Vues | 조회
Pas encore de page vue. | 아직 본 페이지가 없어요.
Téléphone ou ordinateur | 휴대폰 또는 컴퓨터
Appareil | 기기
Téléphone portable | 휴대폰
Grand téléphone | 큰 휴대폰
Ordinateur | 컴퓨터
Tablette | 태블릿
Télévision | TV
Console | 게임기
Inconnu | 알 수 없음
Matomo ne reconnaît pas cette clé | Matomo가 이 키를 알아보지 못해요
cette clé n'a pas accès au site madamecho.com dans Matomo | 이 키로는 Matomo에서 madamecho.com 사이트를 볼 수 없어요
cette clé ne voit pas le site madamecho.com | 이 키로는 madamecho.com 사이트가 보이지 않아요
Matomo ne répond pas | Matomo가 응답하지 않아요
Matomo ne répond pas, délai dépassé | Matomo가 응답하지 않아요 (시간 초과)
Matomo ne répond pas, connexion impossible | Matomo가 응답하지 않아요 (연결 불가)
réponse illisible de Matomo | Matomo 응답을 읽을 수 없어요
erreur de Matomo | Matomo 오류

# Plus, manuel et assistant
Sommaire | 차례
Statistiques du site | 사이트 통계
Ventes et visites du site | 판매와 사이트 방문
À préparer, jour par jour | 날짜별 준비
Prix et allergènes | 가격과 알레르기 유발 성분
Langue, mot de passe, emails, données | 언어, 비밀번호, 이메일, 데이터
Se déconnecter | 로그아웃
Mon compte | 내 계정
IA | AI
Une IA : questions, problèmes, idées | AI: 질문, 문제, 아이디어
Manuel | 설명서
Mode d'emploi, écran par écran | 화면별 사용법
Assistant | 어시스턴트
Questions, problèmes, idées d'amélioration | 질문, 문제, 개선 아이디어
Nouvelle conversation | 새 대화
Pas encore relié | 아직 연결되지 않음
Relier l'assistant dans Paramètres | 설정에서 어시스턴트 연결
Votre message | 메시지
Envoyer | 보내기
Envoyer le rapport à Olivier | Olivier에게 보고서 보내기
Pas maintenant | 나중에
Non envoyé | 보내지 않음
Remplacé par le rapport suivant | 다음 보고서로 대체됨
Rapports envoyés | 보낸 보고서
Écrire à Olivier | Olivier에게 쓰기
Envoyer à Olivier | Olivier에게 보내기
Message envoyé à contact@madamecho.com. | contact@madamecho.com으로 메시지를 보냈어요.
L'email n'est pas parti : réessayez, ou appelez Olivier. | 이메일이 가지 않았어요. 다시 해 보거나 Olivier에게 전화하세요.
Joindre les 10 derniers messages de la conversation | 대화의 마지막 메시지 10개 함께 보내기
À envoyer | 보낼 수 있어요
Plafond du mois, en dollars (0 = aucun) | 이번 달 한도, 달러 (0 = 없음)
Enregistrer le plafond | 한도 저장
Plafond enregistré : aucun. | 한도를 저장했어요: 없음.
(prix publics d'Anthropic ; une question ratée est comptée aussi) | (Anthropic 공개 가격 기준. 실패한 질문도 포함돼요)
Relier l'assistant | 어시스턴트 연결
Clé d'accès Anthropic | Anthropic 접근 키
Modèle | 모델
Ce mois-ci | 이번 달
Nom : « Gestion Madame Cho ». Copiez la clé affichée (elle commence par sk-ant-) : Anthropic ne la montre qu'une fois. | 이름: « Gestion Madame Cho ». 표시된 키(sk-ant-로 시작)를 복사하세요. Anthropic은 한 번만 보여 줘요.
Collez-la ici. La gestion vérifie qu'elle marche avant de l'enregistrer. | 여기에 붙여 넣으세요. 저장하기 전에 작동하는지 확인해요.
Retirer la clé de l'assistant ? Il ne répondra plus. | 어시스턴트 키를 삭제할까요? 더 이상 답하지 않아요.
L'assistant n'est plus relié. | 어시스턴트 연결을 해제했어요.
L'assistant est relié : il répond dans Plus › Assistant. | 어시스턴트를 연결했어요. 더보기 › 어시스턴트에서 답해요.
Collez la clé telle qu'Anthropic l'affiche : elle commence par sk-ant-, sans espace. | Anthropic이 보여 주는 그대로 키를 붙여 넣으세요. sk-ant-로 시작하고 공백이 없어야 해요.
L'assistant n'est pas encore relié : demandez à Olivier de coller la clé dans Paramètres. | 어시스턴트가 아직 연결되지 않았어요. Olivier에게 설정에서 키를 붙여 넣어 달라고 하세요.
L'email n'est pas parti : réessayez, ou prévenez Olivier. | 이메일이 나가지 않았어요. 다시 해 보거나 Olivier에게 알려 주세요.
Rapport envoyé à contact@madamecho.com. | 보고서를 contact@madamecho.com으로 보냈어요.
clé refusée par Anthropic | Anthropic이 키를 거부했어요
cette clé n'a pas le droit d'utiliser ce modèle | 이 키는 이 모델을 쓸 권한이 없어요
modèle introuvable chez Anthropic | Anthropic에 그 모델이 없어요
trop de demandes à la fois, réessayez dans une minute | 요청이 너무 많아요. 1분 뒤에 다시 해 보세요
l'assistant est surchargé, réessayez dans un moment | 어시스턴트가 지금 바빠요. 잠시 뒤에 다시 해 보세요
l'assistant a un souci de son côté, réessayez | 어시스턴트 쪽에 문제가 있어요. 다시 해 보세요
l'assistant met trop de temps à répondre | 어시스턴트 응답이 너무 오래 걸려요
impossible de joindre l'assistant | 어시스턴트에 연결할 수 없어요
l'assistant n'a pas pu répondre à ce message | 어시스턴트가 이 메시지에는 답할 수 없었어요
l'assistant n'est pas relié | 어시스턴트가 연결되어 있지 않아요
cURL manque sur ce serveur | 이 서버에 cURL이 없어요
Clé de l'assistant retirée | 어시스턴트 키 삭제
Assistant relié (clé Anthropic) | 어시스턴트 연결 (Anthropic 키)
Problème | 문제
Amélioration | 개선
Question | 질문

# Paramètres
Langue de l'écran | 화면 언어
Gardé sur cet appareil. Notes, fiches et emails préparés restent en français. | 이 기기에 저장돼요. 메모, 고객 정보, 준비된 이메일은 프랑스어 그대로예요.
Mon mot de passe | 내 비밀번호
Mot de passe actuel | 현재 비밀번호
Changer le mot de passe | 비밀번호 바꾸기
Emails préparés et avis Google | 준비된 이메일과 구글 리뷰
Signature des emails préparés | 준비된 이메일의 서명
Lien pour laisser un avis Google | 구글 리뷰 작성 링크
Fiche Google de Madame Cho › « Demander des avis » › copier le lien. | 구글의 Madame Cho 프로필 › « Demander des avis » › 링크 복사.
Qui a accès | 접근 권한이 있는 사람
Administratrice | 관리자
Membre | 멤버
désactivé | 비활성
invitation en attente | 초대 대기
jamais connecté | 접속한 적 없음
Désactiver | 비활성화
Donner un accès à quelqu'un | 다른 사람에게 접근 권한 주기
Pour une personne de Madame Cho seulement, jamais une IA. Elle reçoit un lien par email. | Madame Cho에서 일하는 사람만 (AI는 안 돼요). 이메일로 링크를 받아요.
Rôle | 역할
Membre (commandes, clients, produits) | 멤버 (주문, 고객, 제품)
Administratrice (aussi les accès et les données) | 관리자 (접근 권한과 데이터도 관리)
Envoyer l'invitation | 초대 보내기
Demandes du site | 사이트 문의
Arrêter l'enregistrement | 자동 저장 끄기
Activer l'enregistrement des demandes du site | 사이트 문의 자동 저장 켜기
Statistiques du site (Matomo) | 사이트 통계 (Matomo)
Les visites du site (Statistiques › Site internet) viennent de Matomo. | 사이트 방문 숫자(통계 › 웹사이트)는 Matomo에서 와요.
État | 상태
relié | 연결됨
pas encore relié | 아직 연결 안 됨
Dernière lecture | 마지막으로 읽은 시각
pas encore | 아직 없음
Remplacer la clé | 키 바꾸기
Relier Matomo | Matomo 연결
Roue dentée « Administration », puis « Personnel » › « Sécurité ». | 톱니바퀴 « Administration »을 누르고 « Personnel » › « Sécurité »로 가세요.
En bas, « Jetons d'authentification » : « Créer un nouveau jeton ». Matomo redemande le mot de passe. | 아래쪽 « Jetons d'authentification »에서 « Créer un nouveau jeton »을 누르세요. Matomo가 비밀번호를 다시 물어봐요.
Description : « Gestion Madame Cho ». Copiez le jeton affiché et collez-le ici. | 설명(Description)에 « Gestion Madame Cho »라고 쓰세요. 화면에 나온 토큰을 복사해서 여기에 붙여 넣으세요.
Clé d'accès de Matomo | Matomo 접근 키
Gardée hors du site, jamais réaffichée. | 사이트 밖에 보관하고, 다시 보여 주지 않아요.
Vérifier et enregistrer | 확인하고 저장
Retirer la clé | 키 삭제
Retirer la clé de Matomo ? Les visites du site ne s'afficheront plus dans la gestion. | Matomo 키를 삭제할까요? 관리 화면에 사이트 방문 숫자가 더 이상 보이지 않아요.
Conservation des données (RGPD) | 데이터 보관 (GDPR)
Chaque nuit : demandes sans suite effacées après 12 mois, clients inactifs après 3 ans, connexions après 6 mois, messages de l'assistant personnel après 12 mois. | 매일 밤: 진행 안 된 문의는 12개월, 활동 없는 고객은 3년, 접속 기록은 6개월, 개인 어시스턴트 메시지는 12개월 뒤 삭제돼요.
Dernier passage de nuit | 마지막 야간 작업
Dernier effacement | 마지막 삭제
À effacer maintenant | 지금 삭제할 것
aucun | 없음
Demandes du site sans suite depuis plus de 11 mois : supprimez aussi leurs emails dans contact@ (P-02, premier lundi du mois) : | 11개월 넘게 진행 안 된 사이트 문의예요. contact@에서 해당 이메일도 지우세요 (P-02, 매월 첫 월요일):
Lancer l'effacement maintenant | 지금 삭제 실행
Effacer maintenant ce qui a dépassé sa durée de conservation ? | 보관 기간이 지난 것을 지금 삭제할까요?
Miroir pour le Drive | Drive용 사본
Chaque nuit, une copie réduite (sans email, téléphone ni notes) part dans un tableur du Drive (dossier 10). | 매일 밤 간추린 사본(이메일, 전화, 메모 제외)을 Drive 스프레드시트(10번 폴더)에 복사해요.
actif | 켜짐
arrêté | 꺼짐
Dernière copie | 마지막 복사
jamais | 없음
Adresse | 주소
Clé à coller dans le script Google | Google 스크립트에 붙여 넣을 키
(elle ne sera plus jamais affichée) : | (다시는 보이지 않아요):
Créer une nouvelle clé (l'ancienne cesse de marcher) | 새 키 만들기 (이전 키는 더 이상 안 돼요)
Créer la clé du miroir | 사본 키 만들기
Arrêter le miroir | 사본 중지
Reprise des données et export | 데이터 가져오기와 내보내기
Reprise : fichier JSON préparé depuis Qonto (jamais dans le dépôt du site). Sans risque à relancer. | 가져오기: Qonto로 만든 JSON 파일이에요 (사이트 저장소에는 절대 넣지 않아요). 다시 실행해도 괜찮아요.
Fichier de reprise (.json) | 가져오기 파일 (.json)
Importer | 가져오기
Export complet en JSON (sans comptes, clé ni conversations), pour une analyse. Ce n'est pas une sauvegarde : celle-ci est chez OVH. Contient des données de clients : à ranger dans le Drive de Madame Cho. | 전체 내보내기: JSON 파일 하나(계정, 키, 대화 제외), 분석용이에요. 백업이 아니에요. 백업은 OVH에 있어요. 고객 정보가 있으니 Madame Cho의 Drive에만 보관하세요.
Télécharger l'export complet | 전체 데이터 내보내기 다운로드
Contrôle technique | 기술 점검
Base de données | 데이터베이스
indisponible | 사용할 수 없음
Données rangées | 데이터 위치
hors du dossier du site | 사이트 폴더 밖
dans un dossier fermé du site (repli) | 사이트 안의 잠긴 폴더 (대체 위치)
Connexion chiffrée | 암호화된 연결
essai local | 로컬 테스트
pas de https | https 아님
Emails signés (DKIM) | 이메일 서명 (DKIM)
signature du site présente | 사이트 서명 있음
dkim.php absent | dkim.php 없음
Carte du site | 사이트 메뉴
carte absente | 메뉴 없음
Matomo relié | Matomo 연결됨
Matomo pas encore relié | Matomo 아직 연결 안 됨
Dernières connexions | 최근 접속
Réussie | 성공
oui | 예
non | 아니요
oubli | 비밀번호 찾기
nouveau mot de passe | 새 비밀번호
bloqué | 차단됨
miroir | 사본
Gardées 6 mois. Connexion inconnue : changez le mot de passe et prévenez Olivier. | 6개월 보관해요. 모르는 접속이 있으면 비밀번호를 바꾸고 Olivier에게 알려 주세요.
Aucune. | 없어요.

# Messages après une action
Avis reçu noté. | 리뷰 받음으로 기록했어요.
Avis reçu noté. Merci ! | 리뷰 받음으로 기록했어요. 감사해요!
Ce compte existe déjà. | 이미 있는 계정이에요.
Ce fichier n'est pas un JSON lisible. | 읽을 수 있는 JSON 파일이 아니에요.
Choisissez deux tailles ou parfums différents et un coefficient. | 서로 다른 크기나 맛 두 가지와 배수를 고르세요.
Choisissez la taille ou le parfum, et une quantité (par exemple 120 ou 0,5). | 크기나 맛, 그리고 수량을 고르세요 (예: 120 또는 0,5).
Choisissez le fichier JSON de reprise (2 Mo au plus). | 가져오기용 JSON 파일을 고르세요 (최대 2 MB).
Choisissez un ingrédient. | 재료를 고르세요.
Client créé. | 고객을 만들었어요.
Collez la clé telle que Matomo l'affiche : une suite de lettres et de chiffres, sans espace. | Matomo에 나온 그대로 키를 붙여 넣으세요. 공백 없이 글자와 숫자로 된 값이에요.
Commande annulée. | 주문을 취소했어요.
Commande confirmée : envoyez la confirmation au client et ajoutez le retrait à votre agenda. | 주문을 확정했어요. 고객에게 확정 이메일을 보내고 픽업을 캘린더에 추가하세요.
Commande créée. | 주문을 만들었어요.
Commande créée. Le client a reçu l'accusé de réception par email. | 주문을 만들었어요. 고객이 이메일로 접수 확인을 받았어요.
Commande créée. L'accusé de réception n'a pas pu partir : prévenez Olivier. | 주문을 만들었어요. 접수 확인 메일을 보내지 못했어요. Olivier에게 알려 주세요.
Commande modifiée. | 주문을 수정했어요.
Rien n'a changé dans la commande. | 주문에서 바뀐 것이 없어요.
Commande remise. Pensez à proposer un avis Google au client. | 전달 완료로 기록했어요. 고객에게 구글 리뷰를 부탁해 보세요.
Commentaire ajouté. | 메모를 추가했어요.
Copie créée : choisissez la date de retrait. | 복사본을 만들었어요. 픽업 날짜를 고르세요.
Demande d'avis notée sur la fiche du client. | 고객 정보에 리뷰 요청을 기록했어요.
Demande d'avis notée. | 리뷰 요청을 기록했어요.
Donnez un nom au nouvel ingrédient. | 새 재료 이름을 적어 주세요.
Donnez un nom à l'ingrédient. | 재료 이름을 적어 주세요.
Données personnelles effacées. Les commandes restent pour les comptes et les statistiques, sans nom ni coordonnées. Pensez aussi aux emails de ce client dans contact@ et, s'il y a des factures, gardez-les (obligation comptable). | 개인 정보를 삭제했어요. 주문은 이름과 연락처 없이 회계와 통계용으로 남아요. contact@에 있는 이 고객의 이메일도 정리하고, 청구서가 있다면 보관하세요 (회계 의무).
Enregistré. | 저장했어요.
Fiche enregistrée. | 저장했어요.
Indiquez un email valide et un nom. | 올바른 이메일 주소와 이름을 적어 주세요.
Ingrédient ajouté. | 재료를 추가했어요.
Ingrédient enregistré. | 재료를 저장했어요.
Les coûts et les allergènes des recettes suivent. | 레시피의 원가와 알레르기 유발 성분도 따라 바뀌어요.
Le lien d'avis doit être un lien Google (https://g.page/r/…/review). | 리뷰 링크는 구글 링크여야 해요 (https://g.page/r/…/review).
Le lien de la fiche technique doit commencer par https:// | 제품 시트 링크는 https://로 시작해야 해요.
Le mot de passe actuel n'est pas le bon. | 현재 비밀번호가 맞지 않아요.
Le nom ne peut pas être vide. | 이름을 비워 둘 수 없어요.
Les deux nouveaux mots de passe ne sont pas identiques. | 두 새 비밀번호가 같지 않아요.
Matomo est relié : les visites du site sont dans Statistiques › Site internet. | Matomo를 연결했어요. 사이트 방문은 통계 › 웹사이트에 있어요.
Matomo n'est plus relié : les chiffres du site ne s'affichent plus ici. | Matomo 연결을 끊었어요. 사이트 숫자는 더 이상 여기에 보이지 않아요.
Miroir arrêté : l'ancienne clé ne marche plus. | 사본을 중지했어요. 이전 키는 더 이상 안 돼요.
Mot de passe changé. Les autres appareils devront se reconnecter. | 비밀번호를 바꿨어요. 다른 기기에서는 다시 로그인해야 해요.
Paiement enregistré. | 결제를 저장했어요.
Pour effacer, tapez EFFACER en majuscules. | 삭제하려면 대문자로 EFFACER를 입력하세요.
Problème résolu. | 문제를 해결됨으로 표시했어요.
Problème signalé : il reste visible partout jusqu'à ce qu'il soit résolu. | 문제를 신고했어요. 해결될 때까지 어디서나 보여요.
Proposition notée. Quand le client accepte par écrit, confirmez la commande. | 견적을 기록했어요. 고객이 글로 수락하면 주문을 확정하세요.
Recette copiée : vérifiez les quantités (les œufs, les fruits entiers…). | 레시피를 복사했어요. 수량을 확인하세요 (달걀, 통과일…).
L'email d'invitation n'a pas pu partir. | 초대 이메일을 보내지 못했어요.
Les nouvelles demandes du site s'ajouteront toutes seules ici (l'email à contact@ continue d'arriver). | 이제 새 사이트 문의가 여기에 자동으로 추가돼요 (contact@로 오는 이메일도 계속 와요).
Les demandes du site ne s'ajoutent plus ici ; elles arrivent toujours par email. | 사이트 문의가 더 이상 여기에 추가되지 않아요. 이메일로는 계속 와요.
Chaque nouvelle commande, du site ou saisie ici, envoie de nouveau un accusé de réception au client. | 사이트 주문이든 여기서 입력한 주문이든, 새 주문마다 다시 고객에게 접수 확인 메일이 가요.
Les clients ne reçoivent plus d'accusé de réception automatique. | 이제 고객에게 자동 접수 확인 메일이 가지 않아요.
Arrêter l'accusé de réception | 접수 확인 메일 끄기
Activer l'accusé de réception | 접수 확인 메일 켜기

# Historique (textes écrits par la gestion)
Fiche client créée | 고객 정보 생성
Demande créée | 문의 생성
Demande envoyée par le formulaire du site | 사이트 문의 양식으로 접수
Reprise des données | 데이터 가져오기
Export complet téléchargé | 전체 데이터 내보내기 다운로드
Mot de passe changé | 비밀번호 변경
Signature des emails ou lien d'avis modifié | 이메일 서명 또는 리뷰 링크 수정
Enregistrement des demandes du site activé | 사이트 문의 자동 저장 켬
Enregistrement des demandes du site arrêté | 사이트 문의 자동 저장 끔
Accusé de réception automatique des demandes du site activé | 사이트 문의 자동 접수 확인 메일 켬
Accusé de réception automatique des demandes du site arrêté | 사이트 문의 자동 접수 확인 메일 끔
Miroir pour le Drive arrêté | Drive용 사본 중지
Nouvelle clé du miroir pour le Drive | Drive용 사본 새 키
Clé de Matomo retirée (statistiques du site) | Matomo 키 삭제 (사이트 통계)
Matomo relié (statistiques du site) | Matomo 연결 (사이트 통계)
Données du client exportées (droit d'accès ou de portabilité) | 고객 정보 내보내기 (열람권 또는 이동권)
Avis Google demandé | 구글 리뷰 요청
Avis Google reçu | 구글 리뷰 받음
Client passé inactif | 고객 비활성화
Client réactivé | 고객 다시 활성화
demande du client | 고객 요청
fin de conservation | 보관 기간 끝
site | 사이트
système | 시스템

# Mois
janvier | 1월
février | 2월
mars | 3월
avril | 4월
mai | 5월
juin | 6월
juillet | 7월
août | 8월
septembre | 9월
octobre | 10월
novembre | 11월
décembre | 12월
janv. | 1월
févr. | 2월
avr. | 4월
juil. | 7월
sept. | 9월
oct. | 10월
nov. | 11월
déc. | 12월
Les 7 derniers jours | 최근 7일
Visites du site | 사이트 방문
Demandes reçues | 받은 문의
Confirmées | 확정
Matomo à relier | Matomo 연결 필요
Matomo ne répond pas | Matomo가 응답하지 않아요
Date passée : marquez-les remises ou annulées. | 날짜가 지났어요. 전달 완료 또는 취소로 표시해 주세요.
Propositions sans réponse | 답장 없는 견적
Faites la facture dans Qonto à partir du relevé, puis notez son numéro. | 내역서로 Qonto에서 청구서를 만든 뒤 번호를 적어 주세요.
Reçues ces 7 derniers jours | 최근 7일 동안 받은 주문
Confirmées ces 7 derniers jours | 최근 7일 동안 확정된 주문
Remises ces 7 derniers jours | 최근 7일 동안 전달한 주문
Échanges | 연락 기록
Échanges avec le client | 고객과의 연락
Ses emails dans Gmail | Gmail에서 이메일 보기
Appeler | 전화하기
Noter un échange | 연락 내용 적기
Appel, SMS, demande pour le retrait… | 전화, 문자, 픽업 관련 요청…
Allergie : seulement l'ingrédient à éviter, jamais d'information de santé. | 알레르기: 피해야 할 재료만 적고, 건강 정보는 적지 않아요.
Livraison moyenne | 평균 배달 금액
HT | 부가세 별도
Suivi de la commande | 주문 진행 기록
la pièce, le kg, la plaque… | 개, kg, 판…
Échanges et historique | 연락과 기록
# Agenda et indispos (07/11/2026)
Agenda | 일정
Retraits, livraisons et indispos | 픽업, 배달, 예약 불가
Ajouter une indispo | 예약 불가 추가
Ajouter l'indispo | 예약 불가 추가하기
Mois précédent | 이전 달
Mois suivant | 다음 달
lun. | 월
mar. | 화
mer. | 수
jeu. | 목
ven. | 금
sam. | 토
dim. | 일
Indispo | 예약 불가
indispo | 예약 불가
aucune commande | 주문 없음
Aucune commande ce jour-là. | 이날은 주문이 없어요.
Sans date de retrait : | 픽업 날짜 없음:
Indispo ce jour-là | 이날 예약 불가로 하기
Indispos à venir | 다가오는 예약 불가
Aucune indispo à venir. | 다가오는 예약 불가가 없어요.
Un jour entier ou une plage horaire (de 14 h à 18 h, par exemple), sur un ou plusieurs jours. La gestion prévient si une commande tombe dessus, et le formulaire du site refuse ces jours et ces moments, sans jamais dire le motif. | 하루 종일 또는 시간대(예: 14시~18시)로, 하루나 여러 날에 걸쳐 정할 수 있어요. 주문이 겹치면 관리 화면이 알려 주고, 사이트 문의 양식에서도 그 날짜와 시간대는 받지 않아요. 이유는 절대 보이지 않아요.
Toute la journée | 하루 종일
toute la journée | 하루 종일
Une plage horaire | 시간대
Du | 시작일
Jusqu'au (compris) | 종료일 (포함)
Vide : un seul jour. | 비워 두면 하루만이에요.
De | 시작 시간
À | 종료 시간
Vacances, salon, déjà complet… | 휴가, 박람회, 이미 꽉 참…
Visible dans la gestion seulement. | 관리 화면에서만 보여요.
Supprimer cette indispo | 이 예약 불가 삭제
Supprimer cette indispo ? | 이 예약 불가를 삭제할까요?
Indispo supprimée. | 예약 불가를 삭제했어요.
Indispo ajoutée. | 예약 불가를 추가했어요.
Indispo modifiée. | 예약 불가를 수정했어요.
Choisissez le premier jour de l'indispo. | 예약 불가 첫날을 골라 주세요.
La date de fin n'est pas lisible. | 종료일을 읽을 수 없어요.
La date de fin est avant la date de début. | 종료일이 시작일보다 앞이에요.
Une indispo dure au plus un an. | 예약 불가는 최대 1년까지예요.
Indiquez l'heure de début et l'heure de fin (par exemple 14:00 et 18:00), ou choisissez « Toute la journée ». | 시작 시간과 종료 시간을 적거나 (예: 14:00과 18:00) ‘하루 종일’을 고르세요.
Voir l'agenda | 일정 보기
# Ventes par gâteau, particuliers (B2C) et pros (B2B), « proposé depuis » (07/11/2026)
Ventes par gâteau | 케이크별 판매
Particuliers (B2C) | 개인 (B2C)
Professionnels (B2B) | 업체 (B2B)
Particulier (B2C) | 개인 (B2C)
Professionnel (B2B) | 업체 (B2B)
Pros (B2B) | 업체 (B2B)
Proposé depuis | 판매 시작
Proposé depuis le | 판매 시작일
(retiré) | (판매 중지)
Sans variante | 옵션 없음
à venir | 예정
depuis aujourd'hui | 오늘부터
Pas encore de gâteau ni de vente. | 아직 케이크도 판매도 없어요.
Commandes remises, depuis le début. Particuliers en TTC, pros en HT. Gâteaux personnalisés hors carte, remises et régularisations : comptés seulement dans le chiffre d'affaires. | 처음부터 전달 완료된 주문이에요. 개인은 부가세 포함, 업체는 부가세 별도 금액이에요. 메뉴에 없는 맞춤 케이크, 할인, 정산 조정은 매출에만 들어가요.
* D'après la première demande qui contient ce gâteau ; la date exacte se note dans sa fiche technique. | * 이 케이크가 들어간 첫 문의 날짜예요. 정확한 날짜는 제품 기술 시트에 적을 수 있어요.
D'après la première demande qui contient ce gâteau ; la date exacte se note dans la fiche technique. | 이 케이크가 들어간 첫 문의 날짜예요. 정확한 날짜는 기술 시트에 적을 수 있어요.
Vide : la date de la première demande qui contient ce gâteau. | 비워 두면 이 케이크가 들어간 첫 문의 날짜를 써요.
Restaurants et entreprises | 레스토랑과 회사
montants HT, comme leurs factures | 금액은 청구서처럼 부가세 별도
Montants TTC | 금액은 부가세 포함
montants HT | 금액 부가세 별도
montants TTC | 금액 부가세 포함

# L'assistant : modifications préparées, confirmées d'un toucher (07/11/2026)
Cette modification a déjà été faite ou écartée. | 이 수정은 이미 했거나 하지 않기로 했어요.
Cette modification a été préparée il y a plus de 24 heures : redemandez-la à l'assistant. | 이 수정은 24시간도 더 전에 준비됐어요. 어시스턴트에게 다시 부탁하세요.
Cette modification ne correspond pas à cette page. | 이 수정은 이 페이지와 맞지 않아요.
La gestion a ouvert le formulaire avec un point à corriger : rien n'a été enregistré. | 고칠 점이 있어서 관리 화면이 양식을 열었어요. 아무것도 저장되지 않았어요.
La fiche a changé depuis que l'assistant a préparé cette modification : rien n'a été fait. Redemandez-la à l'assistant. | 어시스턴트가 이 수정을 준비한 뒤에 내용이 바뀌었어요. 아무것도 하지 않았어요. 어시스턴트에게 다시 부탁하세요.
La fiche a changé depuis que la modification a été préparée : rien n'a été fait. | 수정을 준비한 뒤에 내용이 바뀌었어요. 아무것도 하지 않았어요.
# Pastilles « nouveau » et « a changé » (08/11/2026, FR-041)
Depuis votre dernière visite | 마지막 방문 이후
À regarder en premier | 먼저 볼 것
A changé | 바뀜
Nouveau dans l'outil | 새 기능
Tout marquer comme vu | 모두 확인함으로 표시
Tout est marqué comme vu. | 모두 확인함으로 표시했어요.
Nouvelle demande | 새 문의
Commande créée | 주문 생성
Le client a répondu | 고객이 답장했어요
Problème signalé | 문제 신고됨
Problème résolu | 문제 해결됨
Étape changée | 단계 변경
Paiement noté | 결제 기록
Commande modifiée | 주문 수정
Échange noté | 연락 기록
Mail envoyé au client | 고객에게 메일 보냄
Restaurée | 복원됨
Nouvelle fiche (site) | 새 고객 (사이트)
Nouvelle fiche | 새 고객
Fiche modifiée | 고객 정보 수정
Note ajoutée | 메모 추가
Doublon fusionné | 중복 고객 합침
1 autre changement | 다른 변경 1건
Changé depuis votre dernière visite | 마지막 방문 이후 바뀐 내용
voir la réponse | 답장 보기
Quoi de neuf | 새 소식
Ce qui est nouveau ou a changé depuis votre dernière visite | 마지막 방문 이후 새로 생기거나 바뀐 것
Ce qui est nouveau ou a changé, et les nouveautés de l'outil | 새로 생기거나 바뀐 것, 관리 도구의 새 기능
Commandes et clients | 주문과 고객
Dans l'outil | 관리 도구의 새 기능
Rien de nouveau : vous avez tout vu. | 새로운 것이 없어요. 모두 확인했어요.
Nouveauté | 새 기능
(nouveauté) | (새 기능)
(a changé) | (바뀜)
Les pastilles de couleur | 색깔 표시
Rouge : à regarder en premier. Ambre : quelque chose a changé. Elles s'éteignent quand vous ouvrez la commande ou la fiche. | 빨간색은 먼저 볼 것, 주황색은 바뀐 것이에요. 주문이나 고객 정보를 열면 사라져요.
Les majuscules des noms | 이름의 대문자
Les majuscules oubliées dans les noms et prénoms sont ajoutées toutes seules. Pour corriger un nom : « Corriger le nom ou les coordonnées », sur la fiche ou dans la commande. | 이름에 빠뜨린 대문자는 저절로 붙어요. 이름을 고치려면 고객 정보나 주문에서 ‘이름이나 연락처 고치기’를 눌러요.
Le rappel de retrait | 픽업 알림
La veille du retrait, Aujourd'hui liste les rappels à envoyer au client, par mail ou par SMS. | 픽업 전날, 오늘 화면에 고객에게 보낼 픽업 알림이 나와요. 메일이나 문자로 보내요.
téléphone | 전화번호
prénom | 이름
nom | 성
société | 회사
contact | 담당자
email | 이메일
ville | 도시
canal | 경로
particulier ou professionnel | 고객 종류
nom dans Qonto | Qonto 이름
lettre d'information | 뉴스레터
# Rapprochement avec Qonto (audit n° 2, C14, 07/11/2026)
Rapprochement Qonto | Qonto 대조
Qonto (lecture seule) | Qonto (읽기 전용)
Essayer la lecture | 읽기 테스트
Relier un espace Qonto | Qonto 공간 연결
Relier un autre espace Qonto | 다른 Qonto 공간 연결
Enregistrer l'application Qonto | Qonto 앱 저장
Remplacer l'application Qonto | Qonto 앱 바꾸기
Aucun compte bancaire (facturation seulement) | 은행 계좌 없음 (청구서만)
Ou référence de l'opération, collée à la main | 또는 거래 참조번호를 직접 붙여넣기
Versement Tap to Pay | Tap to Pay 입금
Virement reçu | 받은 이체
Paiements à retrouver dans Qonto | Qonto에서 찾을 결제
Payé (constaté par vous) et retrouvé dans Qonto sont deux choses séparées | ‘결제 완료’(직접 확인)와 ‘Qonto에서 확인’은 서로 달라요
À rapprocher | 대조 필요
Rapproché | 대조 완료
Tous les paiements par carte et virement sont retrouvés dans Qonto. | 카드와 계좌 이체 결제를 모두 Qonto에서 확인했어요.
Paiements pas encore retrouvés dans Qonto | 아직 Qonto에서 확인하지 않은 결제
Référence de l'opération dans Qonto | Qonto 거래 참조 번호
Cochez le ou les paiements que cette opération Qonto regroupe (un versement Tap to Pay peut en réunir plusieurs), puis collez la référence de l'opération. | 이 Qonto 거래에 들어 있는 결제를 체크하고(Tap to Pay 입금 하나에 여러 건이 들어 있을 수 있어요), 거래 참조 번호를 붙여 넣으세요.
Un nom ou un montant seuls ne suffisent pas. | 이름이나 금액만으로는 안 돼요.
Dans Qonto, ouvrez l'opération (versement Tap to Pay ou virement reçu) et copiez sa référence. | Qonto에서 거래(Tap to Pay 입금이나 받은 계좌 이체)를 열고 참조 번호를 복사하세요.
Noter rapprochés | 대조 완료로 표시
Noter rapprochée | 대조 완료로 표시
Rapprocher avec Qonto | Qonto와 대조
Retirer le rapprochement | 대조 취소
Si la référence est fausse, retirez-la : le paiement revient dans la liste « À rapprocher ». | 참조 번호가 틀렸으면 지우세요. 결제가 다시 ‘대조 필요’ 목록에 들어가요.
Derniers rapprochements | 최근 대조
Les espèces ne passent pas par Qonto : elles ne sont pas dans cette liste. | 현금은 Qonto를 거치지 않아서 이 목록에 없어요.
Si un paiement change, son rapprochement est à refaire. | 결제 내용이 바뀌면 다시 대조해야 해요.
Constaté par | 확인한 사람
Espèces : pas de rapprochement | 현금: 대조 없음
Pas noté (avant le 7 novembre 2026) | 기록 없음 (2026년 11월 7일 이전)
Paiement rapproché avec Qonto. | 결제를 Qonto와 대조했어요.
Rapprochement Qonto retiré : le paiement est de nouveau à rapprocher. | Qonto 대조를 취소했어요. 이 결제는 다시 대조해야 해요.
Cochez au moins un paiement. | 결제를 하나 이상 체크하세요.
Rien n'a été noté. | 아무것도 적지 않았어요.
Un des paiements cochés n'est plus à rapprocher : rechargez la page. | 체크한 결제 중 하나는 더 이상 대조할 필요가 없어요. 페이지를 새로 고침하세요.
Collez la référence de l'opération dans Qonto (au moins 4 caractères). | Qonto 거래 참조 번호를 붙여 넣으세요(4자 이상).
Un montant ne suffit pas : collez la référence de l'opération dans Qonto. | 금액만으로는 안 돼요. Qonto 거래 참조 번호를 붙여 넣으세요.
Un nom ne suffit pas : collez la référence de l'opération dans Qonto. | 이름만으로는 안 돼요. Qonto 거래 참조 번호를 붙여 넣으세요.
Les espèces n'ont pas de rapprochement Qonto. | 현금은 Qonto 대조가 없어요.
Cette commande n'a pas de paiement à retrouver dans Qonto. | 이 주문에는 Qonto에서 찾을 결제가 없어요.
Rapprochement Qonto retiré | Qonto 대조 취소
Rapprochement Qonto à refaire : le paiement a changé | Qonto 대조 다시 필요: 결제 내용이 바뀌었어요
# Rapprochement automatique avec Qonto (demande d'Olivier du 13/11/2026)
Ouvrir le Rapprochement Qonto | Qonto 대조 열기
Paiements retrouvés tout seuls dans Qonto | Qonto에서 알아서 찾은 결제
La gestion retrouve toute seule les paiements dans Qonto : ici, seulement ce qui est à vérifier. | 관리 화면이 Qonto에서 결제를 알아서 찾아요. 여기에는 확인할 것만 나와요.
À vérifier | 확인 필요
Paiements à vérifier | 확인할 결제
Rien à vérifier : tous les paiements suivis sont retrouvés dans Qonto. | 확인할 것이 없어요. 확인 대상 결제를 모두 Qonto에서 찾았어요.
La gestion retrouve toute seule les paiements dans Qonto. Ceux-ci demandent votre œil, un toucher suffit : | 관리 화면이 Qonto에서 결제를 알아서 찾아요. 아래 결제만 직접 봐 주세요. 한 번 누르면 돼요.
Carte pas retrouvée | 카드 결제를 찾지 못함
Virement pas arrivé | 이체가 들어오지 않음
Paiement pas retrouvé | 결제를 찾지 못함
Moyen de paiement pas noté | 결제 수단이 적혀 있지 않음
Chèques à confirmer | 수표 확인 필요
Virement à confirmer | 이체 확인 필요
Vente par carte pas notée | 적히지 않은 카드 판매
Virement sans paiement noté | 결제가 적히지 않은 이체
Aucun versement Tap to Pay de Qonto ne contient ce paiement par carte. | Qonto의 Tap to Pay 입금 중에 이 카드 결제가 들어 있는 것이 없어요.
C'était en espèces | 현금이었어요
Il est dans un versement Tap to Pay | Tap to Pay 입금에 들어 있어요
Noté payé par virement il y a plus de 7 jours, mais aucun virement reçu dans Qonto ne correspond. | 7일도 더 전에 계좌 이체로 결제했다고 적었는데, Qonto에 맞는 이체가 없어요.
Noté payé (moyen « Autre ») il y a plus de 7 jours, mais rien dans Qonto ne correspond. | 7일도 더 전에 결제했다고(수단 ‘기타’) 적었는데, Qonto에 맞는 것이 없어요.
Il est dans Qonto | Qonto에 있어요
Comment a-t-elle été payée ? La gestion la retrouvera ensuite toute seule dans Qonto. | 어떻게 결제했나요? 알려 주면 관리 화면이 Qonto에서 알아서 찾아요.
Ces commandes payées font exactement ce montant. Est-ce que ce sont leurs chèques ? | 이 결제된 주문들을 더하면 딱 이 금액이에요. 이 주문들의 수표인가요?
Oui, ce sont leurs chèques | 네, 이 주문들의 수표예요
Même montant qu'une commande payée. Est-ce son paiement ? | 결제된 주문과 금액이 같아요. 그 주문의 결제인가요?
Oui, c'est son paiement | 네, 그 주문의 결제예요
Non, aucune | 아니요, 해당 없어요
Ce versement contient une vente par carte qui n'est pas notée payée dans la gestion (les ventes de la veille ; le lundi, celles du vendredi au dimanche). | 이 입금에는 관리 화면에 결제로 적히지 않은 카드 판매가 들어 있어요 (전날 판매분, 월요일에는 금요일부터 일요일까지의 판매분).
Noter payée par carte | 카드 결제로 표시
C'est cette commande | 이 주문이에요
Vente sans commande | 주문 없는 판매
Par exemple une vente au marché, jamais saisie dans la gestion. | 예를 들어 관리 화면에 입력하지 않은 장터 판매예요.
Des commandes de ce montant ne sont pas notées payées : | 이 금액의 주문이 아직 결제로 적히지 않았어요:
Noter payée et rapprochée | 결제 완료와 대조 완료로 표시
Noter payées et rapprochées | 결제 완료와 대조 완료로 표시
Aucune commande en attente de paiement n'a ce montant. | 결제를 기다리는 주문 중에 이 금액인 것은 없어요.
Ce n'est pas une vente | 판매가 아니에요
Pas une vente | 판매 아님
Vérifiée autrement | 다른 방법으로 확인함
Comment le paiement a-t-il été vérifié ? | 결제를 어떻게 확인했나요?
Par exemple : payé sur l'ancien terminal, chèque encaissé au Crédit Mutuel avant la liaison. | 예: 예전 단말기로 결제함, 연결 전에 Crédit Mutuel에 수표를 입금함.
Noter vérifiée hors Qonto | Qonto 밖에서 확인함으로 표시
Vérifiée hors Qonto | Qonto 밖에서 확인함
Le rapprochement automatique n'a pas pu se faire : réessayez dans un moment. | 자동 대조를 하지 못했어요. 잠시 뒤에 다시 해 보세요.
Qonto n'a pas pu être lu en entier : | Qonto를 다 읽지 못했어요:
Qonto n'a pas pu être lu en entier. | Qonto를 다 읽지 못했어요.
Qonto n'a pas pu être lu en entier depuis plus de 3 jours : les paiements pas retrouvés ne sont plus signalés. Reliez Qonto à nouveau dans Paramètres › Qonto. | 3일 넘게 Qonto를 다 읽지 못했어요. 찾지 못한 결제를 더 이상 알려 주지 않아요. 설정 › Qonto에서 Qonto를 다시 연결하세요.
Qonto n'a pas pu être lu en entier depuis plus de 3 jours : les paiements ne sont plus retrouvés. | 3일 넘게 Qonto를 다 읽지 못했어요. 결제를 더 이상 찾지 못해요.
Paramètres › Qonto | 설정 › Qonto
Prévenez Olivier. | Olivier에게 알려 주세요.
Dernière lecture de Qonto : | 마지막으로 Qonto를 읽은 때:
Qonto pas encore lu. | 아직 Qonto를 읽지 않았어요.
Relire Qonto | Qonto 다시 읽기
Qonto relu. | Qonto를 다시 읽었어요.
Encaissement Qonto | Qonto 입금
Encaissement Qonto remis à vérifier | Qonto 입금을 다시 확인 대상으로 돌림
Remettre à vérifier | 다시 확인 대상으로
Remis à vérifier. | 다시 확인 대상으로 돌렸어요.
Rapprocher à la main | 직접 대조하기
Rarement utile : la gestion le fait toute seule. Pour un cas qu'elle ne sait pas trouver. | 거의 필요 없어요. 관리 화면이 알아서 해요. 관리 화면이 찾지 못하는 경우에만 써요.
Notés payés avant le 7 novembre 2026 : la gestion les cherche dans Qonto et note ceux qu'elle retrouve, sans jamais signaler les autres. Rien à faire. | 2026년 11월 7일 전에 결제로 적은 주문이에요. 관리 화면이 Qonto에서 찾아서 찾은 것만 적고, 나머지는 알리지 않아요. 할 일은 없어요.
Les espèces ne passent pas par Qonto : elles ne sont jamais cherchées. Si un paiement change, la gestion le recherche toute seule. Rien n'est jamais écrit dans Qonto. | 현금은 Qonto를 거치지 않아서 찾지 않아요. 결제 내용이 바뀌면 관리 화면이 다시 알아서 찾아요. Qonto에는 아무것도 쓰지 않아요.
Annuler | 취소
Annuler ce rapprochement ? La gestion ne le refera pas toute seule. | 이 대조를 취소할까요? 관리 화면이 다시 알아서 대조하지 않아요.
Rapprochement annulé : la gestion ne le refera pas toute seule. | 대조를 취소했어요. 관리 화면이 다시 알아서 대조하지 않아요.
retrouvé tout seul | 알아서 찾음
La gestion le cherche toute seule dans Qonto | 관리 화면이 Qonto에서 알아서 찾는 중
Payé avant le suivi automatique : jamais signalé | 자동 확인 전에 결제됨: 알리지 않음
Si la gestion s'est trompée, retirez-le : elle ne le refera pas toute seule. | 관리 화면이 잘못 대조했으면 취소하세요. 다시 알아서 대조하지 않아요.
Moyen de paiement noté. | 결제 수단을 적었어요.
Retrouvée tout de suite dans Qonto. | Qonto에서 바로 찾았어요.
Noté : vérifiée hors Qonto. | Qonto 밖에서 확인함으로 적었어요.
Cet encaissement n'est plus dans la dernière lecture de Qonto : rechargez la page. | 이 입금은 마지막으로 읽은 Qonto 내용에 더 이상 없어요. 페이지를 새로 고침하세요.
Choisissez une commande. | 주문을 고르세요.
Noté : la gestion ne les rapprochera pas de cet encaissement. | 적었어요. 관리 화면이 이 주문들을 이 입금과 대조하지 않을 거예요.
Cette commande n'est plus en attente de paiement : rechargez la page. | 이 주문은 더 이상 결제를 기다리지 않아요. 페이지를 새로 고침하세요.
Une de ces commandes n'est plus en attente de paiement : rechargez la page. | 이 주문 중 하나는 더 이상 결제를 기다리지 않아요. 페이지를 새로 고침하세요.
Commande notée payée par carte et rapprochée avec Qonto. | 주문을 카드 결제로 표시하고 Qonto와 대조했어요.
Commande notée payée par virement et rapprochée avec Qonto. | 주문을 계좌 이체 결제로 표시하고 Qonto와 대조했어요.
Mis de côté : il ne sera plus montré. Pour revenir en arrière : « Mis de côté », en bas de l'écran. | 제외했어요. 더 이상 보이지 않아요. 되돌리려면 화면 아래 ‘제외한 입금’을 여세요.
Cette commande est déjà rapprochée : rechargez la page. | 이 주문은 이미 대조했어요. 페이지를 새로 고침하세요.
Encaissement Qonto introuvable : rechargez la page. | Qonto 입금을 찾을 수 없어요. 페이지를 새로 고침하세요.
Ce paiement a changé entre-temps : rechargez la page. | 그사이에 결제 내용이 바뀌었어요. 페이지를 새로 고침하세요.
Cette commande n'a plus de paiement à retrouver dans Qonto. | 이 주문에는 Qonto에서 찾을 결제가 더 이상 없어요.
Dites en quelques mots comment le paiement a été vérifié. | 결제를 어떻게 확인했는지 짧게 적어 주세요.
impossible de joindre Qonto | Qonto에 연결할 수 없어요
cURL manque sur ce serveur | 이 서버에 cURL이 없어요
espace Qonto pas relié | Qonto 공간이 연결되어 있지 않아요
réponse inattendue de Qonto (organisation) | Qonto에서 뜻밖의 응답이 왔어요 (조직)
identifiant ou secret de l'application refusé par Qonto | Qonto가 앱 ID나 비밀 키를 거부했어요
autorisation expirée ou déjà utilisée : reliez l'espace à nouveau | 권한이 만료되었거나 이미 사용되었어요. 공간을 다시 연결하세요
accès refusé par Qonto : reliez l'espace à nouveau | Qonto가 접근을 거부했어요. 공간을 다시 연결하세요
Qonto refuse cette lecture (droit manquant sur l'application) | Qonto가 이 읽기를 거부했어요 (앱 권한 부족)
trop de demandes à Qonto, réessayez dans une minute | Qonto에 요청이 너무 많아요. 1분 뒤에 다시 해 보세요
Qonto a un souci de son côté, réessayez plus tard | Qonto 쪽에 문제가 있어요. 나중에 다시 해 보세요
# Écran Obligations (spécification 004, lot 1, 08/11/2026)
Obligations | 의무
Démarche | 할 일
Démarches et échéances pour être en règle | 규정을 지키기 위한 할 일과 정기 일정
Tout ce qu'il faut faire ou prouver pour être en règle, le plus urgent d'abord. | 규정을 지키기 위해 해야 하거나 증명해야 하는 모든 일이에요. 가장 급한 일이 먼저 나와요.
Les miennes | 내 일
Échéances | 정기 일정
Urgent | 급함
En attente d'une réponse | 답을 기다리는 중
Date à confirmer | 날짜 확인 필요
Plus tard | 나중에
Rien d'urgent. | 급한 일은 없어요.
Faites et sans objet | 완료와 해당 없음
Importante | 중요
Échéance | 기한
Récurrente | 정기
Sans objet | 해당 없음
Envoyé, réponse attendue | 보냄, 답 기다림
Youngmi et Olivier | Youngmi와 Olivier
Haute | 높음
Normale | 보통
Basse | 낮음
Chaque année | 매년
Chaque trimestre | 분기마다
Chaque mois | 매달
Le premier lundi du mois | 매달 첫 월요일
Arrêtée | 중단됨
Liste de départ pas encore reprise. | 처음 목록을 아직 넣지 않았어요.
Olivier ajoute la liste vérifiée des démarches et des échéances ; d'ici là, cette liste n'est pas complète. | Olivier가 확인한 할 일과 정기 일정 목록을 넣을 거예요. 그때까지 이 목록은 완전하지 않아요.
Liste de départ à relire. | 처음 목록을 다시 읽어 주세요.
Si une démarche manque, ajoutez-la. | 빠진 할 일이 있으면 추가하세요.
Reste à relire : | 아직 읽지 않은 사람:
J'ai relu la liste | 목록을 다시 읽었어요
Merci : votre relecture de la liste de départ est notée. | 고마워요. 처음 목록을 다시 읽은 것을 기록했어요.
Échéances qui reviennent | 되풀이되는 정기 일정
Aucune échéance pour l'instant. | 아직 정기 일정이 없어요.
Chaque échéance crée sa démarche dans « À faire » quand son rappel commence (30 jours avant, sauf autre choix), une fois par période. Une date inconnue reste « à confirmer » : elle n'est jamais devinée. | 정기 일정마다 알림이 시작되면(따로 정하지 않으면 30일 전) 기간마다 한 번씩 ‘할 일’에 할 일이 생겨요. 모르는 날짜는 ‘날짜 확인 필요’로 남고, 절대 추측하지 않아요.
Ajouter une échéance | 정기 일정 추가
Reprise de la liste de départ | 처음 목록 넣기
Fichier CSV | CSV 파일
Reprendre ce fichier | 이 파일 넣기
Choisissez un fichier CSV de moins de 500 ko. | 500KB보다 작은 CSV 파일을 고르세요.
Nouvelle démarche | 새 할 일
Modifier la démarche | 할 일 수정
Ajouter la démarche | 할 일 추가
Démarche ajoutée. | 할 일을 추가했어요.
Démarche modifiée. | 할 일을 수정했어요.
Démarche introuvable. | 할 일을 찾을 수 없어요.
Quoi faire | 할 일
Une phrase courte qui commence par un verbe. | 동사로 시작하는 짧은 문장으로 적어요.
Où le faire | 어디서 하나요
L'outil, la page et l'endroit exacts : site, Drive (dossier), mail, appel… | 정확한 도구, 페이지, 위치: 사이트, Drive(폴더), 이메일, 전화…
L'outil, la page et l'endroit exacts. | 정확한 도구, 페이지, 위치.
Pourquoi (facultatif) | 이유 (선택)
Jamais de nom ni de donnée d'un client particulier. | 개인 고객의 이름이나 정보는 절대 적지 마세요.
Pour qui | 누구의 일
Pour le | 기한
Rappel (jours avant) | 알림 (며칠 전)
Date à confirmer (inconnue pour l'instant) | 날짜 확인 필요 (아직 모름)
Priorité | 우선순위
Importante : la preuve est obligatoire pour la clore (DDPP, assurance, impôts…) | 중요: 닫으려면 증빙이 꼭 필요해요 (DDPP, 보험, 세금…)
Importante : la preuve est obligatoire pour clore chaque démarche | 중요: 할 일을 닫으려면 매번 증빙이 꼭 필요해요
D'où vient-elle (facultatif) | 어디서 온 일인지 (선택)
Quoi | 무엇을
Où le faire ? | 어디서 하나요?
Pourquoi | 왜
Rappel avant l'échéance | 기한 전 알림
D'où vient-elle | 어디서 온 일
Preuve | 증빙
Raison | 이유
Ouvrir la preuve dans le Drive | Drive에서 증빙 열기
À confirmer | 확인 필요
Et maintenant | 이제 할 일
C'est fait | 완료
Lien de la preuve dans le Drive | Drive의 증빙 링크
Lien de la preuve dans le Drive (facultatif) | Drive의 증빙 링크 (선택)
Rangez d'abord la pièce dans le Drive (récépissé, attestation, rapport), puis copiez son lien. | 먼저 서류(접수증, 증명서, 보고서)를 Drive에 넣고 그 링크를 복사하세요.
Envoyé, j'attends la réponse | 보냄, 답 기다림
Par exemple : envoyé en ligne, numéro de dossier noté dans la fiche d'identité. | 예: 온라인으로 보냄, 서류 번호는 회사 정보 문서에 적음.
Noter « envoyé » | ‘보냄’으로 기록
Pourquoi ? | 왜요?
Marquer sans objet | 해당 없음으로 표시
Rouvrir | 다시 열기
Remettre cette démarche à faire ? | 이 일을 다시 할 일로 돌릴까요?
C'est noté : fait. | 기록했어요: 완료.
C'est noté : envoyé, réponse attendue. | 기록했어요: 보냄, 답 기다림.
C'est noté : sans objet. | 기록했어요: 해당 없음.
La démarche est de nouveau à faire. | 다시 할 일이 됐어요.
Le lien doit être une adresse du Drive (https://drive.google.com/… ou https://docs.google.com/…). | 링크는 Drive 주소여야 해요 (https://drive.google.com/… 또는 https://docs.google.com/…).
Cette démarche est importante : collez le lien de la preuve (récépissé, attestation, rapport) rangée dans le Drive. | 중요한 일이에요. Drive에 넣은 증빙(접수증, 증명서, 보고서)의 링크를 붙여 넣으세요.
Dites pourquoi elle est sans objet. | 왜 해당 없는지 적어 주세요.
Écrivez ce qu'il faut faire (le titre). | 할 일(제목)을 적어 주세요.
Dites où le faire : l'outil, la page et l'endroit exacts. | 어디서 하는지 적어 주세요: 정확한 도구, 페이지, 위치.
Donnez la date de la prochaine échéance, ou cochez « Date à confirmer ». | 다음 기한 날짜를 적거나 ‘날짜 확인 필요’를 체크하세요.
Ajoutée | 추가됨
Modifiée | 수정됨
Faite | 완료됨
Envoyée, réponse attendue | 보냄, 답 기다림
Rouverte | 다시 열림
Nouvelle échéance | 새 정기 일정
Modifier l'échéance | 정기 일정 수정
Ajouter l'échéance | 정기 일정 추가
Revient | 반복
Prochaine échéance | 다음 기한
Arrêter cette échéance | 이 정기 일정 중단
Reprendre cette échéance | 이 정기 일정 다시 시작
Arrêter cette échéance ? Les démarches déjà créées restent. | 이 정기 일정을 중단할까요? 이미 생긴 할 일은 남아요.
Échéance ajoutée : sa démarche apparaîtra dans « À faire » quand son rappel commencera. | 정기 일정을 추가했어요. 알림이 시작되면 ‘할 일’에 나와요.
Échéance arrêtée : plus de nouvelle démarche. | 정기 일정을 중단했어요. 새 할 일은 더 생기지 않아요.
Échéance reprise. | 정기 일정을 다시 시작했어요.
L'écran Obligations est réservé à Youngmi et à Olivier. | 의무 화면은 Youngmi와 Olivier만 볼 수 있어요.
Cette date n'est pas valide : choisissez-la dans le calendrier, ou cochez « Date à confirmer ». | 날짜가 올바르지 않아요. 달력에서 고르거나 ‘날짜 확인 필요’를 체크하세요.
Une phrase courte qui commence par un verbe, jamais un nom de client. | 동사로 시작하는 짧은 문장으로 적고, 고객 이름은 절대 적지 마세요.
Nouveau client professionnel : vérifier les obligations | 새 사업자 고객: 의무 확인하기
Nouveau gâteau pour un client professionnel : vérifier les obligations | 사업자 고객의 새 케이크: 의무 확인하기
Nouveau client professionnel | 새 사업자 고객
Gâteau sur mesure pour un client professionnel : vérifier les obligations | 사업자 고객의 맞춤 케이크: 의무 확인하기
Première livraison pour un client professionnel : vérifier les obligations | 사업자 고객 첫 배달: 의무 확인하기
Gâteau sur mesure pour un client professionnel | 사업자 고객의 맞춤 케이크
Première livraison pour un client professionnel | 사업자 고객 첫 배달
Date d'avant la modification | 수정 전 날짜
Calendrier | 일정
Date d'avant la modification de l'échéance : gardez-la si elle est toujours due, sinon « Sans objet ». | 정기 일정을 고치기 전의 날짜예요. 아직 해야 하면 그대로 두고, 아니면 ‘해당 없음’을 누르세요.
Renvoyer le mail de la semaine | 이번 주 메일 다시 보내기
Renvoyer maintenant le mail interne « Obligations de la semaine » à contact@ ? | 내부 메일 ‘이번 주 의무’를 지금 contact@로 다시 보낼까요?
Le mail « Obligations de la semaine » est parti à contact@. | ‘이번 주 의무’ 메일을 contact@로 보냈어요.
L'envoi a encore échoué : prévenez Olivier (signature DKIM du site). | 다시 보내지 못했어요. Olivier에게 알려 주세요 (사이트 DKIM 서명).
Rien à renvoyer. | 다시 보낼 것이 없어요.
Nouveau gâteau pour un client professionnel | 사업자 고객의 새 케이크
Gestion : la fiche du client (lien ci-dessus). mesdemarches.agriculture.gouv.fr › Mes démarches : déclaration d'activité (Cerfa 13984) et dérogation à l'agrément (Cerfa 13982). Les récépissés dans le Drive : 01 › 09-Certifications, labels et agréments. En cas de doute : la DDPP des Hauts-de-Seine. | 관리 화면: 고객 정보(위 링크). mesdemarches.agriculture.gouv.fr › Mes démarches: 활동 신고(Cerfa 13984)와 위생 승인 면제(Cerfa 13982). 접수증은 Drive: 01 › 09-Certifications, labels et agréments. 잘 모르면 Hauts-de-Seine DDPP에 물어보세요.
Vendre à un professionnel peut créer de nouvelles obligations ; ce n'est pas toujours le cas. Avant de confirmer ou de livrer, vérifiez : 1) ce qu'il fait des gâteaux : un restaurant ou un commerce qui les sert ou les revend (la dérogation à l'agrément, Cerfa 13982, doit peut-être le compter parmi les destinataires), ou une entreprise qui les offre ou les sert à ses équipes (à vérifier aussi) ; 2) les produits, les quantités par semaine et la distance de livraison ; 3) la déclaration d'activité et la dérogation déjà faites auprès de la DDPP ; 4) la facture professionnelle (mentions obligatoires). Si une démarche a été faite, collez le lien du récépissé et touchez « C'est fait ». S'il n'y a rien à faire, touchez « Sans objet » et écrivez la raison et sa source (DDPP, Ithea, page officielle). | 사업자에게 팔면 새 의무가 생길 수 있어요. 항상 그런 것은 아니에요. 확정하거나 배달하기 전에 확인하세요: 1) 케이크를 어떻게 쓰는지: 케이크를 내놓거나 다시 파는 레스토랑이나 가게(위생 승인 면제 Cerfa 13982에 받는 곳으로 넣어야 할 수 있어요), 또는 직원에게 주거나 내놓는 회사(이것도 확인); 2) 제품, 주당 수량, 배달 거리; 3) DDPP에 이미 한 활동 신고와 면제 신청; 4) 사업자 청구서(필수 기재 사항). 신청을 했으면 접수증 링크를 붙여 넣고 ‘완료’를 누르세요. 할 일이 없으면 ‘해당 없음’을 누르고 이유와 출처(DDPP, Ithea, 공식 페이지)를 적으세요.
L'écran Obligations | 의무 화면
Plus › Obligations : tout ce qu'il faut faire ou prouver pour être en règle, le plus urgent en haut, avec les échéances qui reviennent. | 더보기 › 의무: 규정을 지키기 위해 해야 하거나 증명할 모든 일, 가장 급한 일이 맨 위에, 되풀이되는 정기 일정과 함께 있어요.
# Écran Hygiène (spécification 004, lot 2, 08/11/2026)
Hygiène | 위생
Froid, réceptions, fournées et livraisons du jour | 오늘의 냉장·입고·생산·배달
Les relevés du jour : froid, réceptions, fournées et livraisons. Rien ne s'efface : une erreur se corrige. | 오늘의 기록: 냉장 온도, 입고, 생산, 배달. 아무것도 지워지지 않아요. 잘못 쓴 것은 고칠 수 있어요.
L'écran Hygiène est réservé à Youngmi et à Olivier. | 위생 화면은 Youngmi와 Olivier만 볼 수 있어요.
Plages à confirmer par Youngmi. | Youngmi가 확인할 온도 범위가 있어요.
Les plages préremplies sont les seuils de la réglementation (pâtisserie à la crème : 3 °C au plus ; congelé : -18 °C ou moins). | 미리 넣어 둔 범위는 규정의 기준이에요 (크림 디저트: 최대 3 °C, 냉동: -18 °C 이하).
Vérifier les appareils | 기기 확인하기
Appareils | 기기
Froid | 냉장·냉동
Réceptions | 입고
Fournées | 생산
Fournée | 생산
Réception | 입고
Livraisons aux restaurants | 레스토랑 배달
Réfrigérateur | 냉장고
Congélateur | 냉동고
Vitrine réfrigérée | 냉장 진열장
Caisson isotherme | 보냉 상자
Fait | 완료
Au départ des livraisons | 배달 출발할 때
Plage à saisir | 범위를 입력하세요
Température lue (°C) | 읽은 온도 (°C)
Noter | 기록
Hors plage : qu'avez-vous fait ? | 범위 밖: 어떻게 했나요?
Porte fermée, produits déplacés ou jetés, réglage du thermostat, réparateur appelé… | 문을 닫음, 제품을 옮기거나 버림, 온도 조절, 수리 기사 부름…
Hors plage | 범위 밖
Corrigé | 고침
Aucun appareil : ajoutez vos frigos dans « Appareils ». | 기기가 없어요. ‘기기’에서 냉장고를 추가하세요.
Un relevé par appareil et par jour de production, de préférence le matin. | 생산하는 날마다 기기당 한 번, 되도록 아침에 기록해요.
Deux relevés par appareil et par jour de production : le matin et le soir. | 생산하는 날마다 기기당 두 번: 아침과 저녁.
Aucune réception notée. | 기록된 입고가 없어요.
Noter une réception | 입고 기록하기
Pour les matières premières fragiles (crème, œufs, beurre, fruits) : le produit, le lot et la date limite, ou une photo de l'étiquette. | 상하기 쉬운 재료(크림, 달걀, 버터, 과일): 제품, 로트, 유통기한을 적거나 라벨 사진을 찍어요.
Aucune fournée notée. | 기록된 생산이 없어요.
Noter une fournée | 생산 기록하기
Chaque fournée reçoit son numéro de lot (date et gâteau) et sa date limite, reprise de la durée de conservation que vous avez fixée. | 생산할 때마다 로트 번호(날짜와 케이크)와, 정해 둔 보관 기간으로 계산한 유통기한이 붙어요.
Aucune livraison notée. | 기록된 배달이 없어요.
Départ d'une livraison | 배달 출발
Pas de production aujourd'hui | 오늘은 생산 없음
Noter « pas de production aujourd'hui » ? Aucun relevé ne sera attendu. | ‘오늘은 생산 없음’으로 기록할까요? 오늘은 기록이 필요 없어요.
Pas de production ce jour-là. | 이날은 생산이 없었어요.
Aucun relevé n'est attendu. | 기록할 것이 없어요.
Finalement, je produis | 생산하기로 했어요
un jour passé ne se complète pas après coup ; un relevé faux se corrige depuis sa fiche. | 지난 날은 나중에 채우지 않아요. 잘못된 기록은 그 기록 화면에서 고쳐요.
Étiquette en photo | 라벨 사진
Photo de l'étiquette (facultatif) | 라벨 사진 (선택)
Elle remplace le produit, le lot et la date si vous êtes pressée. | 바쁠 때는 제품, 로트, 날짜 대신 사진만 찍어도 돼요.
Fournisseur (facultatif) | 공급업체 (선택)
Lot | 로트
Date limite | 유통기한
Température à la réception (facultatif, °C) | 받을 때 온도 (선택, °C)
Noter la réception | 입고 기록
Choisir le gâteau | 케이크 선택
Autre gâteau (sur mesure) | 다른 케이크 (주문 제작)
Nom du gâteau (si « Autre ») | 케이크 이름 (‘다른 케이크’일 때)
Quantité (facultatif) | 수량 (선택)
ou durée (jours) | 또는 기간 (일)
Retenir cette durée pour ce gâteau (la date limite se calculera seule) | 이 케이크의 기간으로 저장 (유통기한이 자동으로 계산돼요)
Réceptions utilisées (facultatif) | 사용한 입고 (선택)
Réceptions utilisées | 사용한 입고
Noter la fournée | 생산 기록
Sans commande | 주문 없음
Commande (facultatif) | 주문 (선택)
Une commande d'hier, d'aujourd'hui ou de demain ; elle choisit le restaurant. | 어제, 오늘, 내일의 주문이에요. 주문을 고르면 레스토랑이 정해져요.
Choisir le restaurant | 레스토랑 선택
ou le restaurant | 또는 레스토랑
Lots livrés | 배달한 로트
Notez d'abord la fournée pour relier ses lots à la livraison. | 로트를 배달과 연결하려면 먼저 생산을 기록하세요.
Température au départ (facultatif, °C) | 출발 온도 (선택, °C)
Celle du caisson isotherme ou de la boîte, au moment de partir. | 출발할 때 보냉 상자나 상자의 온도.
Noter le départ | 출발 기록
Arrivée | 도착
Départ | 출발
Les 30 derniers jours | 최근 30일
Pas de production | 생산 없음
Exporter pour un contrôle | 점검용 내보내기
Au | 까지
Télécharger (CSV) | 내려받기 (CSV)
Rien n'est effacé pour l'instant : la durée de conservation n'est pas encore fixée. | 보관 기간이 아직 정해지지 않아서 지금은 아무것도 지우지 않아요.
Appareils de froid | 냉장·냉동 기기
Arrêté | 사용 중지
Confirmer cette plage | 이 범위 확인
Ajouter un appareil | 기기 추가
En service | 사용 중
La plage vient de vous : la gestion ne la devine pas. Un caisson isotherme sert aux livraisons ; il n'a pas de relevé du matin. | 온도 범위는 직접 정해요. 관리 화면은 짐작하지 않아요. 보냉 상자는 배달용이라 아침 기록이 없어요.
Durées de conservation des gâteaux | 케이크 보관 기간
En jours après la fournée. Vide : la date limite se tape à chaque fournée. 0 : à consommer le jour même. | 생산한 날부터 며칠인지 적어요. 비워 두면 생산할 때마다 유통기한을 입력해요. 0: 당일 소비.
Jours | 일
Réglages | 설정
Relevés de froid par jour de production | 생산하는 날의 온도 기록 횟수
Un (le matin) | 한 번 (아침)
Deux (le matin et le soir) | 두 번 (아침과 저녁)
Garder les relevés et les photos | 기록과 사진 보관 기간
1 an | 1년
2 ans | 2년
3 ans | 3년
5 ans | 5년
10 ans | 10년
Ne rien effacer | 지우지 않기
Frigo de la cuisine | 주방 냉장고
Minimum (°C, facultatif) | 최저 (°C, 선택)
Maximum (°C) | 최고 (°C)
Relevé | 기록
Noté | 기록한 때
Température | 온도
Ce qui a été fait | 한 조치
Numéro de lot | 로트 번호
Livré à | 배달한 곳
Utilisée dans | 사용한 곳
Photo de l'étiquette | 라벨 사진
Version corrigée. | 고친 기록이에요.
Voir la dernière version | 마지막 기록 보기
Annulé | 취소됨
Corriger ce relevé | 이 기록 고치기
Pourquoi cette correction ? | 왜 고치나요?
Erreur de frappe, mauvais appareil… | 오타, 다른 기기…
L'original reste visible avec l'heure et la personne ; rien n'est effacé. | 원래 기록은 시간과 사람과 함께 그대로 보여요. 아무것도 지워지지 않아요.
Enregistrer la correction | 수정 저장
Versions | 기록 변경
Original | 원래 기록
Correction | 수정
Pas encore notée | 아직 기록 안 함
Relevé introuvable. | 기록을 찾을 수 없어요.
Relevé noté. | 기록했어요.
Relevé noté, hors plage, avec ce que vous avez fait. | 범위 밖 온도와 조치를 기록했어요.
Réception notée. | 입고를 기록했어요.
Départ noté. Touchez « Arrivée » une fois sur place. | 출발을 기록했어요. 도착하면 ‘도착’을 누르세요.
Arrivée notée. | 도착을 기록했어요.
L'arrivée est déjà notée. | 도착은 이미 기록했어요.
Livraison introuvable. | 배달을 찾을 수 없어요.
C'est noté : pas de production aujourd'hui. | 기록했어요: 오늘은 생산 없음.
C'est noté : il y a une production aujourd'hui. | 기록했어요: 오늘은 생산이 있어요.
Une fournée ou une livraison est déjà notée aujourd'hui. | 오늘 생산이나 배달이 이미 기록되어 있어요.
Correction notée : l'original reste visible. | 수정을 기록했어요. 원래 기록도 그대로 보여요.
Appareil enregistré. | 기기를 저장했어요.
Durée enregistrée. | 기간을 저장했어요.
Durée retirée : la date limite se tapera à chaque fournée. | 기간을 지웠어요. 생산할 때마다 유통기한을 입력해요.
Réglages enregistrés. | 설정을 저장했어요.
Gâteau introuvable. | 케이크를 찾을 수 없어요.
Une durée s'écrit en jours, de 0 à 365. | 기간은 0일에서 365일 사이로 적어요.
Choisissez un appareil. | 기기를 고르세요.
Tapez la température lue, en chiffres (par exemple 3 ou -18). | 읽은 온도를 숫자로 적어 주세요 (예: 3 또는 -18).
Une température s'écrit en chiffres, par exemple 3 ou -18. | 온도는 숫자로 적어요 (예: 3 또는 -18).
Saisissez au moins la température maximale. | 최고 온도는 꼭 적어 주세요.
La température minimale doit être plus basse que la maximale. | 최저 온도는 최고 온도보다 낮아야 해요.
Donnez un nom à l'appareil (par exemple : frigo de la cuisine). | 기기 이름을 적어 주세요 (예: 주방 냉장고).
Notez le produit avec son lot ou sa date limite, ou prenez l'étiquette en photo. | 제품과 로트 또는 유통기한을 적거나, 라벨을 사진으로 찍어 주세요.
Choisissez le gâteau. | 케이크를 고르세요.
Indiquez la date limite de ce gâteau (ou sa durée de conservation en jours) : la gestion ne la devine jamais. | 이 케이크의 유통기한(또는 보관 일수)을 적어 주세요. 관리 화면은 절대 짐작하지 않아요.
La date limite ne peut pas être avant le jour de la fournée. | 유통기한은 생산한 날보다 빠를 수 없어요.
Choisissez le restaurant (ou la commande). | 레스토랑(또는 주문)을 고르세요.
Dites pourquoi vous corrigez ce relevé. | 왜 고치는지 적어 주세요.
Ce relevé a déjà été corrigé : ouvrez sa dernière version. | 이미 고친 기록이에요. 마지막 기록을 여세요.
La photo n'a pas pu être envoyée (8 Mo au plus) : réessayez. | 사진을 보내지 못했어요 (최대 8 MB). 다시 해 보세요.
Ce fichier n'est pas une photo (JPEG, PNG ou WebP). | 이 파일은 사진이 아니에요 (JPEG, PNG, WebP).
La photo n'a pas pu être gardée : réessayez. | 사진을 저장하지 못했어요. 다시 해 보세요.
Relevé de froid manquant | 빠진 온도 기록
Jour concerné | 해당 날짜
Gestion, Plus › Hygiène, au jour indiqué ci-dessous : touchez « C'est fait » en écrivant dans la note ce qui s'est passé (oubli, frigo vide, pas de production…). Un relevé ne se note jamais après coup. | 관리 화면, 더보기 › 위생, 아래 날짜: 무슨 일이 있었는지(잊음, 냉장고 비어 있음, 생산 없음…) 메모에 적고 ‘완료’를 누르세요. 온도 기록은 절대 나중에 적지 않아요.
Relevés de froid du jour : faits | 오늘 온도 기록: 완료
L'écran Hygiène | 위생 화면
Plus › Hygiène : la température des frigos, les réceptions, les fournées avec leur numéro de lot et les livraisons aux restaurants, notées en quelques touches sur le téléphone. | 더보기 › 위생: 냉장고 온도, 입고, 로트 번호가 붙는 생산, 레스토랑 배달을 휴대폰에서 몇 번만 눌러 기록해요.
# Écran Hygiène, lot 3 : étiquettes et problème sur un lot (spécification 004, 08/11/2026)
Étiquettes des boîtes | 상자 라벨
Étiquette impossible pour l'instant. | 지금은 라벨을 만들 수 없어요.
Ce gâteau n'a pas de fiche produit : une étiquette ne se fait que pour un gâteau de la carte ou de la gamme pro. | 이 케이크는 제품 정보가 없어요. 라벨은 메뉴나 사업자용 제품의 케이크만 만들 수 있어요.
La fiche du gâteau n'est pas validée par Youngmi (Produits › le gâteau › « Fiche validée le »). | Youngmi가 케이크 정보를 아직 확인하지 않았어요 (제품 › 케이크 › ‘확인한 날’).
Les allergènes ne sont pas connus : ni texte sur le site, ni recette dans la gestion. | 알레르기 유발 성분을 알 수 없어요. 사이트 글도, 관리 화면의 레시피도 없어요.
Le texte de l'étiquette n'est pas encore relu (Hygiène › Appareils › Étiquettes des gâteaux). | 라벨 글을 아직 확인하지 않았어요 (위생 › 기기 › 케이크 라벨).
Les conditions de conservation manquent (Hygiène › Appareils › Étiquettes des gâteaux). | 보관 방법이 없어요 (위생 › 기기 › 케이크 라벨).
Le nom et l'adresse de l'exploitant manquent (Hygiène › Appareils › Réglages). | 사업자 이름과 주소가 없어요 (위생 › 기기 › 설정).
La fournée n'a pas de date limite ou de numéro de lot. | 이 생산에는 유통기한이나 로트 번호가 없어요.
Format | 형식
Nombre | 개수
Planche A4 (24 étiquettes de 63,5 x 33,9 mm) | A4 시트 (63.5 x 33.9 mm 라벨 24개)
Rouleau (étiquettes de 55 x 30 mm) | 롤 (55 x 30 mm 라벨)
Sans liste d'ingrédients : saisissez la recette du gâteau, puis relisez le texte de l'étiquette. | 재료 목록이 없어요. 케이크 레시피를 입력한 뒤 라벨 글을 다시 확인하세요.
Préparer les étiquettes | 라벨 준비
En cas de problème | 문제가 생기면
Problème sur ce lot | 이 로트에 문제
Que s'est-il passé ? | 무슨 일이 있었나요?
Qui l'a signalé, quoi, quand : un restaurant, un client malade, un défaut vu en cuisine… Pas de nom de particulier. | 누가, 무엇을, 언제 알렸는지: 레스토랑, 아픈 고객, 주방에서 본 문제… 개인 고객 이름은 적지 마세요.
Ouvrir le suivi du problème | 문제 처리 시작
Ouvrir un problème sur ce lot ? La gestion montre qui l'a reçu et les étapes du retrait. | 이 로트에 문제를 기록할까요? 누가 받았는지와 회수 단계를 보여 줘요.
Problème en cours sur ce lot. | 이 로트에 처리 중인 문제가 있어요.
Suivre les étapes | 단계 보기
Étiquettes | 라벨
Planche A4 de 24 étiquettes (3 x 8, 63,5 x 33,9 mm). À l'impression : taille réelle (100 %), sans marges ajoutées. | 라벨 24개 A4 시트 (3 x 8, 63.5 x 33.9 mm). 인쇄할 때: 실제 크기(100%), 여백 추가 없음.
Rouleau 55 x 30 mm : une étiquette par page. À l'impression, choisissez l'imprimante à étiquettes et le format 55 x 30 mm. | 55 x 30 mm 롤: 한 페이지에 라벨 하나. 인쇄할 때 라벨 프린터와 55 x 30 mm 형식을 고르세요.
Étiquette impossible pour l'instant : voyez ce qui manque sur la fiche du lot. | 지금은 라벨을 만들 수 없어요. 로트 기록에서 빠진 것을 확인하세요.
Lot introuvable. | 로트를 찾을 수 없어요.
Problème sur un lot | 로트 문제
Problème introuvable. | 문제를 찾을 수 없어요.
Ne vendez plus et ne livrez plus ce lot. | 이 로트는 더 이상 팔거나 배달하지 마세요.
En cas de malaise grave, le 15 d'abord. | 심하게 아픈 사람이 있으면 먼저 15번에 전화하세요.
Fabriqué le | 만든 날
Ouvert | 시작
Clos | 종료
Qui a reçu ce lot ? | 이 로트를 누가 받았나요?
Restaurants livrés | 배달한 레스토랑
Aucune livraison reliée à ce lot. | 이 로트와 연결된 배달이 없어요.
Commandes peut-être concernées | 관련됐을 수 있는 주문
Les commandes de ce gâteau retirées ou livrées entre la fournée et sa date limite : à vérifier une par une. | 생산한 날부터 유통기한까지 찾아가거나 배달한 이 케이크의 주문이에요. 하나씩 확인하세요.
Matières premières utilisées | 사용한 재료
Aucune réception reliée à ce lot. | 이 로트와 연결된 입고가 없어요.
Les étapes du retrait | 회수 단계
Retirer le lot | 로트 회수
Mettre de côté tout ce qui reste du lot (cuisine, frigo, vitrine) et ne plus le vendre ni le livrer. | 남은 로트(주방, 냉장고, 진열장)를 모두 따로 두고 더 이상 팔거나 배달하지 마세요.
Prévenir les clients | 고객에게 알리기
Appeler chaque restaurant livré et chaque client qui a peut-être reçu le lot : ne pas servir, ne pas manger, rapporter ou jeter. | 배달한 레스토랑과 이 로트를 받았을 수 있는 고객에게 전화하세요: 내놓지 말고, 먹지 말고, 돌려주거나 버리기.
Informer la DDPP | DDPP에 알리기
Envoyer à la DDPP des Hauts-de-Seine le brouillon ci-dessous, depuis votre messagerie (la gestion ne l'envoie jamais). | 아래 초안을 직접 메일로 Hauts-de-Seine DDPP에 보내세요 (관리 화면은 절대 보내지 않아요).
Déclarer sur RappelConso si la DDPP le demande | DDPP가 요청하면 RappelConso에 신고
Site officiel rappel.conso.gouv.fr : un rappel public seulement si le lot a pu être mangé par des particuliers ou si la DDPP le demande. | 공식 사이트 rappel.conso.gouv.fr: 개인 고객이 먹었을 수 있거나 DDPP가 요청할 때만 공개 회수를 해요.
Décocher | 체크 해제
Brouillon pour la DDPP | DDPP용 초안
À coller dans un mail à la DDPP des Hauts-de-Seine, envoyé par vous depuis contact@ (la gestion n'envoie rien). Relisez-le avant : il reprend les étapes déjà cochées. | contact@에서 Hauts-de-Seine DDPP에 보내는 메일에 붙여 넣으세요 (관리 화면은 아무것도 보내지 않아요). 보내기 전에 다시 읽어 보세요. 이미 체크한 단계가 들어 있어요.
Clore | 끝내기
Bilan (obligatoire s'il reste des étapes) | 정리 (남은 단계가 있으면 필수)
Par exemple : la DDPP n'a pas demandé de rappel public. | 예: DDPP가 공개 회수를 요청하지 않았어요.
Clore le problème | 문제 끝내기
Clore ce problème ? | 이 문제를 끝낼까요?
Étape notée. | 단계를 기록했어요.
Étape inconnue. | 알 수 없는 단계예요.
Ce problème est clos. | 끝난 문제예요.
Ce problème est déjà clos. | 이미 끝난 문제예요.
Il reste des étapes : cochez-les, ou écrivez dans le bilan pourquoi elles ne s'appliquent pas. | 남은 단계가 있어요. 체크하거나, 해당하지 않는 이유를 정리에 적으세요.
Problème ouvert : suivez les étapes, la démarche est aussi dans Obligations. | 문제를 기록했어요. 단계를 따라가세요. 의무에도 할 일이 생겼어요.
Problème clos. Pensez à clore aussi la démarche dans Obligations, avec le lien de la preuve. | 문제를 끝냈어요. 의무의 할 일도 증빙 링크와 함께 닫으세요.
Décrivez le problème en une phrase (qui l'a signalé, quoi, quand). | 문제를 한 문장으로 적어 주세요 (누가, 무엇을, 언제).
Problème sur un lot : retrait et information | 로트 문제: 회수와 알림
Gestion, Plus › Hygiène › la fiche du lot › « Problème sur ce lot » : cochez chaque étape une fois faite. Rangez les preuves (mail à la DDPP, notes d'appel) dans le Drive. | 관리 화면, 더보기 › 위생 › 로트 기록 › ‘이 로트에 문제’: 단계를 마칠 때마다 체크하세요. 증빙(DDPP 메일, 통화 메모)은 Drive에 넣으세요.
Étiquettes des gâteaux | 케이크 라벨
L'étiquette ne reprend que ce que vous avez relu ici, avec les allergènes du site (ou de la recette pour la gamme pro), la date limite et le numéro du lot. | 라벨에는 여기서 확인한 글과, 사이트의 알레르기 성분(사업자용 제품은 레시피), 유통기한, 로트 번호만 들어가요.
Relu | 확인함
À relire | 확인 필요
Fiche non validée | 정보 미확인
Par exemple : au réfrigérateur, entre 0 et 4 °C. | 예: 냉장고에서 0~4 °C.
Ingrédients, du plus lourd au plus léger | 재료 (무거운 것부터)
Proposés depuis la recette : vérifiez les noms et l'ordre (les ingrédients comptés à la pièce, comme les œufs, sont à la fin : placez-les selon leur poids). Les allergènes s'impriment en gras. | 레시피에서 가져왔어요. 이름과 순서를 확인하세요 (달걀처럼 개수로 센 재료는 맨 뒤에 있으니 무게에 맞게 옮기세요). 알레르기 성분은 굵게 인쇄돼요.
J'ai relu ce texte | 이 글을 확인했어요
Problème en cours : ne se livre plus | 문제 진행 중: 더 이상 배송하지 않아요
Je livre quand même (seulement si la gestion signale la distance : dites pourquoi dans la note) | 그래도 배송해요 (관리 화면이 거리를 알릴 때만: 메모에 이유를 적어 주세요)
La distance de ce restaurant n'est pas encore tapée (Plus › Obligations › Volumes › Restaurants livrés). | 이 레스토랑의 거리를 아직 입력하지 않았어요 (더보기 › 의무 › 물량 › 배달한 레스토랑).
Ce restaurant est plus loin que la distance de la dérogation : la DDPP doit avoir donné son accord avant de livrer. | 이 레스토랑은 예외 허가 거리보다 멀어요. 배송 전에 DDPP의 동의가 있어야 해요.
La distance de ce restaurant n'est pas encore tapée (Plus › Obligations › Volumes › Restaurants livrés). Pour noter le départ quand même, cochez « Je livre quand même » et dites pourquoi dans la note. | 이 레스토랑의 거리를 아직 입력하지 않았어요 (더보기 › 의무 › 물량 › 배달한 레스토랑). 그래도 출발을 기록하려면 ‘그래도 배송해요’를 체크하고 메모에 이유를 적어 주세요.
Ce restaurant est plus loin que la distance de la dérogation : la DDPP doit avoir donné son accord avant de livrer. Pour noter le départ quand même, cochez « Je livre quand même » et dites pourquoi dans la note. | 이 레스토랑은 예외 허가 거리보다 멀어요. 배송 전에 DDPP의 동의가 있어야 해요. 그래도 출발을 기록하려면 ‘그래도 배송해요’를 체크하고 메모에 이유를 적어 주세요.
Écrivez dans la note pourquoi vous livrez quand même (distance vérifiée, accord de la DDPP…). | 그래도 배송하는 이유를 메모에 적어 주세요 (거리 확인, DDPP 동의…).
Voir les restaurants | 레스토랑 보기
Un problème est en cours sur ce lot : il ne se vend plus et ne se livre plus, ses étiquettes ne s'impriment plus jusqu'à la clôture du problème. | 이 로트에 문제가 진행 중이에요. 문제를 마칠 때까지 팔지도, 배송하지도 않고, 라벨도 인쇄하지 않아요.
Un seul total pour tous les gâteaux : la réglementation fixe un plafond par catégorie de produits. Demandez à la DDPP dans quelle catégorie vont vos gâteaux. D'ici là, « Sous le seuil saisi » veut dire seulement : sous le chiffre tapé plus bas, pas « en règle ». | 모든 케이크를 합한 하나의 합계예요. 규정은 제품 분류마다 한도를 정해요. 케이크가 어느 분류인지 DDPP에 물어보세요. 그때까지 ‘입력한 기준 이하’는 아래에 입력한 숫자보다 적다는 뜻일 뿐, ‘규정에 맞다’는 뜻이 아니에요.
Ces chiffres sont confirmés par la DDPP pour la catégorie de mes gâteaux (à cocher à chaque changement) | DDPP가 제 케이크 분류에 맞게 확인한 숫자예요 (바꿀 때마다 체크하세요)
Retirer la confirmation | 확인 취소
Vous avez proposé ce lien : c'est à Youngmi de le vérifier. | 이 링크를 제안한 사람이에요. 확인은 영미가 해요.
Aucun gâteau vendu sans poids. | 무게 없이 판 케이크가 없어요.
Les autres gâteaux (pas vendus ces dernières semaines) | 다른 케이크 (최근 몇 주 동안 팔지 않음)
Le gâteau contient du gluten : dans les ingrédients, écrivez la céréale (par exemple « farine de blé ») pour qu'elle s'imprime en gras. | 이 케이크에는 글루텐이 있어요. 재료에 곡물 이름(예: « farine de blé »)을 적어야 굵게 인쇄돼요.
Aucune réception notée (expliquez dans la note) | 기록한 입고 없음 (메모에 이유를 적어 주세요)
Note (obligatoire si rien n'est coché) | 메모 (아무것도 체크하지 않으면 필수)
Produits du placard, réception non relevée… | 찬장 재료, 기록하지 않은 입고…
Lots livrés non notés (expliquez dans la note) | 배송한 로트를 기록하지 않음 (메모에 이유를 적어 주세요)
Note (obligatoire si aucun lot n'est coché) | 메모 (로트를 체크하지 않으면 필수)
Traçabilité | 추적
Traçabilité incomplète | 추적 정보 불완전
Aucune réception notée | 기록한 입고 없음
Lots livrés non notés | 배송한 로트를 기록하지 않음
Cochez les réceptions utilisées, ou « Aucune réception notée » en expliquant pourquoi dans la note. | 사용한 입고를 체크하거나, ‘기록한 입고 없음’을 체크하고 메모에 이유를 적어 주세요.
Cochez les lots livrés, ou « Lots livrés non notés » en expliquant pourquoi dans la note. | 배송한 로트를 체크하거나, ‘배송한 로트를 기록하지 않음’을 체크하고 메모에 이유를 적어 주세요.
Écrivez dans la note pourquoi rien n'est relié (produits du placard, réception non relevée, fournée non notée…). | 연결된 기록이 없는 이유를 메모에 적어 주세요 (찬장 재료, 기록하지 않은 입고, 기록하지 않은 생산…).
Le numéro de lot n'a pas pu être attribué : réessayez. | 로트 번호를 정하지 못했어요. 다시 시도해 주세요.
Le froid reste attendu. | 냉장 온도 기록은 여전히 필요해요.
Livraisons à vérifier | 확인할 배송
Pendant la période, ces livraisons ont été notées sans leurs lots : ce lot en faisait peut-être partie. | 이 기간에 로트 없이 기록된 배송이에요. 이 로트가 들어 있었을 수 있어요.
Les commandes de ce gâteau, et les commandes sur mesure, retirées ou livrées entre la fournée et sa date limite : à vérifier une par une. | 생산한 날부터 유통기한까지 찾아가거나 배달한 이 케이크의 주문과 맞춤 주문이에요. 하나씩 확인하세요.
Traçabilité incomplète : aucune réception reliée à la fournée. | 추적 정보 불완전: 이 생산에 연결된 입고가 없어요.
Déclarer le rappel sur RappelConso | RappelConso에 회수 신고
Obligatoire dès qu'un rappel auprès des consommateurs est décidé : le lot a pu être reçu par des particuliers, ou servi par un restaurant à ses clients. Déclarer sur rappel.conso.gouv.fr, après avoir informé la DDPP. Demandez à chaque restaurant si des gâteaux ont été servis ou s'il les a encore. Sans objet seulement si aucun gâteau du lot n'a pu arriver chez un consommateur (tout est encore chez vous ou chez le restaurant, ou jeté) : dites où sont les gâteaux, et ce qu'a dit la DDPP. | 소비자 대상 회수를 정하면 의무예요. 개인 고객이 이 로트를 받았거나, 레스토랑이 손님에게 냈을 수 있을 때예요. DDPP에 알린 뒤 rappel.conso.gouv.fr에 신고하세요. 레스토랑마다 케이크를 손님에게 냈는지, 아직 가지고 있는지 물어보세요. 로트의 케이크가 소비자에게 하나도 가지 않았을 때만 해당 없음이에요 (모두 아직 가게나 레스토랑에 있거나 버렸을 때). 케이크가 어디 있는지, DDPP가 뭐라고 했는지 적어 주세요.
Note (obligatoire si sans objet) | 메모 (해당 없음이면 필수)
Chaque étape doit être faite, ou sans objet avec sa raison. La démarche d'Obligations se clôt en même temps. | 모든 단계가 완료되었거나, 이유와 함께 해당 없음이어야 해요. 의무의 할 일도 함께 닫혀요.
Bilan | 정리
Ce qui s'est passé, ce qui a été fait, ce que la DDPP a répondu. | 무슨 일이 있었는지, 무엇을 했는지, DDPP가 뭐라고 답했는지.
Le mail à la DDPP, les notes d'appel : rangés dans le Drive. | DDPP에 보낸 메일, 통화 메모: Drive에 넣어 두세요.
Clore ce problème et sa démarche ? | 이 문제와 할 일을 닫을까요?
Problème clos, et sa démarche dans Obligations avec lui. | 문제를 끝냈고, 의무의 할 일도 함께 닫았어요.
Retirer le lot est toujours à faire. | 로트 회수는 언제나 해야 해요.
Dites pourquoi cette étape est sans objet (et qui l'a dit : la DDPP, par exemple). | 이 단계가 왜 해당 없는지 적어 주세요 (누가 그렇게 말했는지도, 예: DDPP).
Il reste des étapes : marquez chacune « C'est fait » ou « Sans objet » avec sa raison. | 남은 단계가 있어요. 하나씩 ‘완료’ 또는 이유와 함께 ‘해당 없음’으로 표시하세요.
Écrivez le bilan : ce qui s'est passé, ce qui a été fait, ce que la DDPP a répondu. | 정리를 적어 주세요: 무슨 일이 있었는지, 무엇을 했는지, DDPP가 뭐라고 답했는지.
Collez le lien de la preuve rangée dans le Drive (mail à la DDPP, notes d'appel) : la démarche d'Obligations se clôt avec le problème. | Drive에 넣은 증빙(DDPP에 보낸 메일, 통화 메모)의 링크를 붙여 넣으세요. 의무의 할 일이 문제와 함께 닫혀요.
Cette démarche suit un problème sur un lot encore ouvert : clôturez-le dans Hygiène (fiche du problème) ; la démarche se clôt avec lui. | 이 할 일은 아직 열려 있는 로트 문제를 따라가요. 위생(문제 화면)에서 문제를 끝내면 할 일도 함께 닫혀요.
Mention de la date | 날짜 문구
À consommer jusqu'au (date limite : gâteau à la crème, frais) | À consommer jusqu'au (소비기한: 크림 케이크, 생과자)
À consommer de préférence avant le (gâteau sec, biscuit) | À consommer de préférence avant le (마른 과자, 비스킷)
Poids net (facultatif) | 순중량 (선택)
Pour un gâteau vendu emballé à poids fixe. | 정해진 무게로 포장해 파는 케이크일 때.
Écrivez la liste des ingrédients : elle est obligatoire sur l'étiquette. | 재료 목록을 적어 주세요. 라벨에 꼭 들어가야 해요.
Choisissez la mention de la date. | 날짜 문구를 고르세요.
La liste d'ingrédients manque : saisissez la recette du gâteau, puis relisez le texte de l'étiquette (Hygiène › Appareils › Étiquettes des gâteaux). | 재료 목록이 없어요. 케이크 레시피를 입력한 뒤 라벨 글을 확인하세요 (위생 › 기기 › 케이크 라벨).
Choisissez la mention de la date (date limite de consommation ou de préférence) dans Hygiène › Appareils › Étiquettes des gâteaux. | 위생 › 기기 › 케이크 라벨에서 날짜 문구(소비기한 또는 품질유지기한)를 고르세요.
Non vérifié | 확인 안 됨
en montant, indicatif | 금액 기준, 참고용
Les chiffres préremplis sont ceux de la réglementation, à vérifier : changez-les ou confirmez-les dans « Plafonds de la dérogation ». D'ici là, une semaine sous le plafond reste « non vérifiée ». | 미리 넣은 숫자는 규정 기준이라 확인이 필요해요. ‘면제 한도’에서 바꾸거나 확인하세요. 그때까지 한도 아래인 주도 ‘확인 안 됨’으로 남아요.
Commandes sur mesure | 맞춤 주문
Ces commandes n'ont pas de gâteau de la carte : tapez leur poids total pour que les kilos de la semaine soient complets. | 이 주문에는 메뉴의 케이크가 없어요. 주간 킬로그램이 완전하도록 전체 무게를 입력하세요.
Poids total (g) | 전체 무게 (g)
Un poids en grammes, entre 1 et 200 000. | 1에서 200 000 사이의 그램 무게를 입력하세요.
Commande introuvable. | 주문을 찾을 수 없어요.
Distance de livraison à vérifier avant la prochaine commande | 다음 주문 전에 배송 거리 확인
Gestion : Plus › Obligations › Volumes › Restaurants livrés : tapez la distance depuis la cuisine. Plus loin que la distance de la dérogation : la DDPP des Hauts-de-Seine, avant de livrer. | 관리: 더보기 › 의무 › 물량 › 배송하는 레스토랑에서 주방부터의 거리를 입력하세요. 면제 거리보다 멀면 배달하기 전에 오드센 DDPP에 문의하세요.
Lien proposé, à vérifier | 제안된 링크, 확인 필요
C'est le bon document | 맞는 서류예요
Ouvrez-le pour vérifier ; si ce n'est pas le bon, touchez « Modifier » et collez le bon lien. | 열어서 확인하세요. 맞지 않으면 ‘수정’을 눌러 맞는 링크를 붙여 넣으세요.
Merci : le document est vérifié. | 고마워요. 서류를 확인했어요.
Proposer des liens (Olivier) | 링크 제안 (올리비에)
Une ligne par pièce : le code, le lien du Drive, une note facultative, séparés par une barre verticale. Un lien vérifié par Youngmi n'est jamais remplacé. | 서류마다 한 줄: 코드, Drive 링크, 선택 메모를 세로 막대(|)로 나눠요. 영미가 확인한 링크는 절대 바뀌지 않아요.
Liens | 링크
Proposer | 제안
Réservé à Olivier. | 올리비에만 할 수 있어요.
Volumes | 물량
Documents | 서류
Plafonds à confirmer par la DDPP. | DDPP 확인이 필요한 한도예요.
Les chiffres préremplis sont ceux de la réglementation, à vérifier : changez-les ou confirmez-les dans « Plafonds de la dérogation ». | 미리 넣은 숫자는 규정 기준이라 확인이 필요해요. ‘면제 한도’에서 바꾸거나 확인하세요.
Plafonds pas encore saisis. | 한도를 아직 입력하지 않았어요.
Tapez ceux que la DDPP a confirmés dans « Plafonds de la dérogation », plus bas. D'ici là, aucune alerte. | 아래 ‘면제 한도’에 DDPP가 확인한 숫자를 적으세요. 그때까지는 알림이 없어요.
Ventes par semaine | 주별 판매
Les kilos vendus aux restaurants (B2B) et à tous, chaque semaine, d'après le poids d'une pièce de chaque gâteau. La semaine en cours et la suivante comptent aussi les commandes confirmées. Une alerte apparaît dans « À faire » quand les restaurants approchent le plafond. | 케이크 한 개의 무게로 계산한, 주마다 레스토랑(B2B)과 전체에 판 킬로그램이에요. 이번 주와 다음 주는 확정된 주문도 포함해요. 레스토랑 물량이 한도에 가까워지면 ‘할 일’에 알림이 생겨요.
Prévu | 예정
À compléter | 채워야 해요
Sous le seuil saisi | 입력한 기준 이하
Plafond proche | 한도에 가까움
Plafond dépassé | 한도 초과
Aucune vente | 판매 없음
Restaurants | 레스토랑
En tout | 전체
Part des restaurants | 레스토랑 비율
en montant | 금액 기준
Plafond | 한도
Les clients professionnels actifs. La dérogation limite la distance de livraison ; tapez la distance depuis la cuisine (un itinéraire Google Maps suffit). Un restaurant qui arrête passe « inactif » dans sa fiche et sort de cette liste. | 활동 중인 사업자 고객이에요. 면제에는 배달 거리 제한이 있어요. 주방에서의 거리를 적으세요 (구글 지도 경로면 충분해요). 거래를 멈춘 레스토랑은 고객 정보에서 ‘비활동’으로 바꾸면 이 목록에서 빠져요.
Aucun client professionnel actif. | 활동 중인 사업자 고객이 없어요.
Distance (km) | 거리 (km)
Distance à saisir | 거리 입력 필요
Poids d'une pièce | 한 개의 무게
Poids d'une pièce (g) | 한 개의 무게 (g)
Les kilos se calculent avec ce poids, jamais avec un poids deviné. La recette propose un poids (la somme de ses ingrédients en grammes) : pesez de préférence une pièce finie, puis touchez « Confirmer ». | 킬로그램은 이 무게로만 계산하고, 절대 짐작하지 않아요. 레시피가 무게(재료 그램의 합)를 제안해요. 가능하면 완성된 케이크 한 개를 재고 ‘확인’을 누르세요.
Pas de recette pesée : pesez une pièce finie. | 무게가 있는 레시피가 없어요. 완성된 케이크 한 개를 재 주세요.
Plafonds de la dérogation | 면제 한도
Préremplis avec les chiffres de la réglementation (arrêté du 8 juin 2006), à faire confirmer par la DDPP des Hauts-de-Seine : la gestion ne les tient jamais pour sûrs. | 규정(2006년 6월 8일 고시)의 숫자로 미리 넣었어요. 오드센 DDPP의 확인이 필요해요. 관리 화면은 이 숫자를 절대 확실하다고 보지 않아요.
Plafond par semaine (kg) | 주별 한도 (kg)
Plafond si la part des restaurants dépasse la limite (kg) | 레스토랑 비율이 기준을 넘을 때의 한도 (kg)
Limite de la part des restaurants (%) | 레스토랑 비율 기준 (%)
Distance maximale (km) | 최대 거리 (km)
Alerte à partir de (% du plafond) | 알림 시작 (한도의 %)
Ces chiffres sont confirmés par la DDPP | DDPP가 확인한 숫자예요
Documents de preuve | 증빙 서류
Les pièces à montrer lors d'un contrôle, rangées dans le Drive ; la gestion garde seulement le lien, jamais de copie. Une pièce sans lien est « à ajouter ». Avec une date de validité, la gestion prévient 30 jours avant dans « À faire ». | 점검 때 보여 줄 서류로, Drive에 보관해요. 관리 화면에는 링크만 있고 사본은 절대 없어요. 링크가 없는 서류는 ‘추가 필요’예요. 유효 기간이 있으면 30일 전에 ‘할 일’에서 알려 줘요.
Lien à ajouter | 링크 추가 필요
Expiré | 기간 만료
À renouveler bientôt | 곧 갱신 필요
Prêt | 준비됨
Retirés | 뺀 서류
Lien dans le Drive | Drive 링크
Valable jusqu'au (facultatif) | 유효 기간 (선택)
Retirer de la liste | 목록에서 빼기
Remettre dans la liste | 목록에 다시 넣기
Retirer ce document de la liste ? Il restera dans « Retirés ». | 이 서류를 목록에서 뺄까요? ‘뺀 서류’에 남아요.
Ajouter un document | 서류 추가
Aucun document. | 서류가 없어요.
Récépissé de la déclaration d'activité (Cerfa 13984) | 영업 신고 접수증 (Cerfa 13984)
Récépissé de la dérogation à l'agrément (Cerfa 13982) | 위생 승인 면제 접수증 (Cerfa 13982)
CAP Pâtisserie de Youngmi | 영미의 제과 CAP
CAP Boulangerie de Youngmi | 영미의 제빵 CAP
Attestation d'assurance responsabilité civile | 배상 책임 보험 증명서
Rapport de vérification de l'extincteur | 소화기 점검 보고서
Rapport de vérification de l'installation électrique | 전기 설비 점검 보고서
Plan de maîtrise sanitaire | 위생 관리 계획
Registre des traitements (RGPD) | 개인정보 처리 대장 (RGPD)
Un document de preuve arrive à échéance | 증빙 서류의 기한이 다가와요
Gestion : Plus › Obligations › Documents. Rangez le nouveau document dans le Drive, puis collez son lien et sa date de validité. | 관리 화면: 더보기 › 의무 › 서류. 새 서류를 Drive에 넣고 링크와 유효 기간을 붙여 넣으세요.
Volumes de la dérogation : plafond proche ou dépassé | 면제 물량: 한도에 가깝거나 초과
Gestion : Plus › Obligations › Volumes. En cas de dépassement : la DDPP des Hauts-de-Seine (mise à jour de la dérogation, Cerfa 13982, ou demande d'agrément), avant la livraison suivante. | 관리 화면: 더보기 › 의무 › 물량. 초과했다면 다음 배달 전에 오드센 DDPP에 연락해요 (면제 갱신 Cerfa 13982, 또는 위생 승인 신청).
Semaine | 주
Document | 서류
Poids retiré. | 무게를 지웠어요.
Poids enregistré. | 무게를 저장했어요.
Distance enregistrée. | 거리를 저장했어요.
Plafonds enregistrés. | 한도를 저장했어요.
Document enregistré. | 서류를 저장했어요.
Document retiré de la liste : il reste dans « Retirés ». | 서류를 목록에서 뺐어요. ‘뺀 서류’에 남아 있어요.
Document remis dans la liste. | 서류를 목록에 다시 넣었어요.
Un poids en grammes, entre 1 et 20 000. | 1에서 20,000 사이의 그램으로 적어 주세요.
Restaurant introuvable. | 레스토랑을 찾을 수 없어요.
Une distance en kilomètres, entre 0 et 2 000. | 0에서 2,000 사이의 킬로미터로 적어 주세요.
Un nombre positif, s'il vous plaît (par exemple 250). | 양수를 적어 주세요 (예: 250).
Document introuvable. | 서류를 찾을 수 없어요.
Donnez un titre au document. | 서류 제목을 적어 주세요.
La date de validité n'est pas une date. | 유효 기간이 날짜가 아니에요.
Titre | 제목
Confirmer | 확인
Ouvrir | 열기
Texte de l'étiquette relu et enregistré. | 라벨 글을 확인하고 저장했어요.
Écrivez les conditions de conservation (par exemple : au réfrigérateur, entre 0 et 4 °C). | 보관 방법을 적어 주세요 (예: 냉장고에서 0~4 °C).
Exploitant sur les étiquettes | 라벨의 사업자
Madame Cho, numéro et rue, code postal et ville | Madame Cho, 번지와 거리, 우편번호와 도시
Le nom et l'adresse imprimés sur chaque étiquette (l'adresse de production déclarée à la DDPP). | 라벨마다 인쇄되는 이름과 주소 (DDPP에 신고한 생산 주소).
inconnus (ni site, ni recette) | 알 수 없음 (사이트도 레시피도 없음)
À faire | 할 일
Texte trop long pour cette étiquette : raccourcissez la liste d'ingrédients ou choisissez la planche A4. | 이 라벨에는 글이 너무 길어요. 재료 목록을 줄이거나 A4 시트를 고르세요.
# Photos des clients (10/11/2026)
Photo du client | 고객 사진
Masquer la photo | 사진 숨기기
Afficher de nouveau sa photo | 사진 다시 보이기
Masquer la photo de ce client ? Elle est effacée tout de suite et ne sera plus cherchée. | 이 고객의 사진을 숨길까요? 사진은 바로 지워지고 더 이상 찾지 않아요.
Photo masquée : elle est effacée et ne sera plus cherchée pour ce client. | 사진을 숨겼어요. 사진은 지워졌고 이 고객의 사진은 더 이상 찾지 않아요.
C'est noté : la photo sera cherchée au prochain passage du script (une fois par jour). | 알겠어요. 다음 스크립트 실행 때(하루에 한 번) 사진을 찾아볼게요.
Photos des clients | 고객 사진
Une fois par jour, le même script lit dans les contacts de contact@ la photo Google des clients de la gestion (seulement eux), comme Gmail la montre. Elle s'affiche à côté de leur nom. Sur la fiche d'un client, « Photo du client » › « Masquer la photo » si elle ne doit pas apparaître. | 같은 스크립트가 하루에 한 번 contact@의 연락처에서 관리 시스템 고객(그 고객들만)의 구글 사진을 Gmail에 보이는 그대로 읽어요. 사진은 이름 옆에 보여요. 사진이 보이면 안 되는 고객은 고객 정보에서 « 고객 사진 » › « 사진 숨기기 »를 누르세요.
Clients avec une photo | 사진이 있는 고객
Photos masquées | 숨긴 사진
Répertoire du téléphone | 휴대폰 연락처
Chaque heure, le même script écrit le nom et le téléphone des clients dans les Contacts Google de contact@, libellé « Clients Madame Cho », avec « MC » devant le nom. Sur le téléphone où le compte contact@ synchronise ses contacts, le nom s'affiche quand le client appelle. Seulement le nom et le téléphone ; un client effacé disparaît du répertoire. | 같은 스크립트가 매시간 고객의 이름과 전화번호를 contact@의 구글 연락처에 « Clients Madame Cho » 라벨로, 이름 앞에 « MC »를 붙여 저장해요. contact@ 계정의 연락처가 동기화된 휴대폰에서는 고객이 전화하면 이름이 보여요. 이름과 전화번호만 보내고, 삭제된 고객은 연락처에서도 사라져요.
Clients avec un téléphone | 전화번호가 있는 고객
Clients opposés | 거부한 고객
Dernier passage réussi | 마지막 성공 실행
Dernière lecture | 마지막 읽기
À corriger : | 고칠 것:
Le répertoire est déjà allumé. | 연락처 동기화가 이미 켜져 있어요.
Le répertoire est déjà arrêté. | 연락처 동기화가 이미 꺼져 있어요.
Arrêter le répertoire ? Au prochain passage, les contacts des clients sont retirés de contact@ et du téléphone. | 연락처 동기화를 끌까요? 다음 실행 때 고객 연락처가 contact@와 휴대폰에서 지워져요.
Un contact modifié ou effacé sur le téléphone est remis comme dans la gestion au passage suivant : on corrige la fiche du client ici. Un client qui ne veut pas y être : sur sa fiche, « Répertoire du téléphone » › « Ne pas le mettre dans le répertoire ». Arrêter la clé du script ne retire pas les contacts : arrêtez d'abord le répertoire et attendez le passage suivant. | 휴대폰에서 고치거나 지운 연락처는 다음 실행 때 관리 화면의 내용으로 다시 돌아와요. 고칠 때는 여기 고객 정보에서 고쳐요. 연락처에 들어가기를 원하지 않는 고객은 고객 정보에서 « 휴대폰 연락처 » › « 연락처에 넣지 않기 »를 누르세요. 스크립트 키를 꺼도 연락처는 지워지지 않아요. 먼저 연락처 동기화를 끄고 다음 실행을 기다리세요.
Aucun passage complet depuis plus de 3 h, ou une réponse attend d'être écrite dans l'onglet : vérifiez le script dans contact@ (script.google.com › Exécutions). | 3시간 넘게 끝까지 마친 실행이 없거나, 시트 탭에 아직 적히지 않은 답이 있어요. contact@의 스크립트를 확인하세요 (script.google.com › 실행).
200 messages sans réponse : les nouveaux attendent dans l'onglet et arriveront quand Youngmi aura répondu. | 답하지 않은 메시지가 200개예요. 새 메시지는 시트 탭에서 기다리다가 Youngmi가 답하면 도착해요.
Ne pas le mettre dans le répertoire | 연락처에 넣지 않기
Le remettre dans le répertoire | 다시 연락처에 넣기
Retirer ce client du répertoire du téléphone ? Son contact est effacé au prochain passage du script. | 이 고객을 휴대폰 연락처에서 뺄까요? 다음 스크립트 실행 때 연락처가 지워져요.
Ce client a demandé à ne pas être dans le répertoire du téléphone : son nom et son téléphone n'y vont pas. | 이 고객은 휴대폰 연락처에 들어가기를 원하지 않았어요. 이름과 전화번호를 보내지 않아요.
Pas de téléphone : ce client n'est pas dans le répertoire du téléphone. | 전화번호가 없어요. 이 고객은 휴대폰 연락처에 없어요.
Téléphone illisible : corrigez-le pour que ce client aille dans le répertoire du téléphone. | 전화번호를 읽을 수 없어요. 고치면 이 고객이 휴대폰 연락처에 들어가요.
Son nom et son téléphone sont dans le répertoire du téléphone (contacts de contact@), avec « MC » devant le nom. | 이름과 전화번호가 휴대폰 연락처(contact@의 연락처)에 이름 앞에 « MC »를 붙여 들어가 있어요.
Le répertoire du téléphone est arrêté (Paramètres › Réponses des clients). | 휴대폰 연락처 동기화가 꺼져 있어요 (설정 › 고객 답장).
C'est noté : ce client sera retiré du répertoire du téléphone au prochain passage du script. | 알겠어요. 다음 스크립트 실행 때 이 고객을 휴대폰 연락처에서 빼요.
C'est noté : ce client reviendra dans le répertoire du téléphone au prochain passage du script. | 알겠어요. 다음 스크립트 실행 때 이 고객이 휴대폰 연락처에 다시 들어가요.
Les clients dans le répertoire du téléphone | 휴대폰 연락처에 고객
Quand un client appelle, son nom s'affiche sur le téléphone : « MC » puis son nom, et tous les clients sont réunis sous la lettre M et dans le groupe « Clients Madame Cho ». Seulement le nom et le téléphone. Un client qui ne veut pas y être : sur sa fiche, « Répertoire du téléphone » › « Ne pas le mettre dans le répertoire ». | 고객이 전화하면 휴대폰에 이름이 보여요: « MC » 다음에 이름. 모든 고객이 M 글자 아래와 « Clients Madame Cho » 그룹에 모여 있어요. 이름과 전화번호만 보내요. 들어가기를 원하지 않는 고객은 고객 정보에서 « 휴대폰 연락처 » › « 연락처에 넣지 않기 »를 누르세요.
Téléphones illisibles | 읽을 수 없는 전화번호
Dernier bilan | 마지막 결과
Un téléphone illisible (ni français, ni avec « + », ou avec des lettres) ne part pas : corrigez-le sur la fiche du client, par exemple « 06 12 34 56 78 » ou « +82 10 1234 5678 ». | 읽을 수 없는 전화번호(프랑스 번호도 아니고 « + »도 없거나, 글자가 섞인 번호)는 보내지 않아요. 고객 정보에서 고쳐 주세요. 예: « 06 12 34 56 78 » 또는 « +82 10 1234 5678 ».
Arrêter le répertoire (le script retire ses contacts) | 연락처 동기화 끄기 (스크립트가 연락처를 지워요)
Mettre les clients dans le répertoire | 고객을 휴대폰 연락처에 넣기
Au prochain passage du script (en général dans l'heure), les clients arrivent dans les contacts de contact@. | 다음 스크립트 실행 때(보통 한 시간 안에) 고객이 contact@ 연락처에 들어가요.
Au prochain passage du script, les contacts des clients sont retirés de contact@. | 다음 스크립트 실행 때 고객 연락처가 contact@에서 지워져요.
Dernier passage | 마지막 실행
Photo du client masquée (elle ne sera plus cherchée) | 고객 사진 숨김 (더 이상 찾지 않음)
Photo du client : de nouveau autorisée (cherchée au prochain passage du script) | 고객 사진: 다시 허용함 (다음 스크립트 실행 때 찾음)
Le menu à gauche sur l'ordinateur | 컴퓨터에서는 메뉴가 왼쪽에
Sur l'ordinateur et la tablette posée à l'horizontale, le menu quitte le haut de l'écran pour une colonne à gauche, rangée en quatre parties : Au quotidien, Atelier, Entreprise et Aide. Les listes prennent toute la largeur. Sur le téléphone, rien ne change en bas ; la page Plus est rangée avec les mêmes parties. | 컴퓨터와 가로로 놓은 태블릿에서는 메뉴가 화면 위에서 왼쪽 칸으로 옮겨졌어요. 일상 업무, 작업실, 회사, 도움말, 네 부분으로 나뉘어 있어요. 목록은 화면 너비를 다 써요. 휴대폰 아래쪽 메뉴는 그대로이고, 더보기 화면은 같은 부분으로 정리했어요.
Plus lisible sur le téléphone | 휴대폰에서 더 보기 편하게
Comment vos clients vous ont connue | 고객이 Madame Cho를 알게 된 경로
Le formulaire du site demande maintenant au client, s'il veut bien répondre, comment il a connu Madame Cho : bouche-à-oreille, Google, Instagram, un restaurant… Sa réponse est sur la fiche de la commande ; pour une commande reçue autrement, notez-la dans « Modifier la commande ». Les Statistiques comptent ces réponses. Une demande dit aussi par quel bouton du site elle a commencé (anniversaire, Number cake, événement). | 이제 사이트 문의 양식에서 고객에게 Madame Cho를 어떻게 알게 됐는지 물어봐요(답은 선택이에요): 입소문, 구글, 인스타그램, 레스토랑… 답변은 주문 화면에 나와요. 다른 경로로 받은 주문은 « 주문 수정 »에서 적어 주세요. 통계에서 이 답변을 세요. 문의가 사이트의 어느 버튼에서 시작됐는지도 알려 줘요(생일, 넘버 케이크, 이벤트).
Aujourd'hui montre d'abord ce qu'il y a à faire ; « Les 7 derniers jours » est en bas. Dans une commande, la ligne sous les ronds dit le geste à faire, un seul mail est ouvert à la fois, et les trois aides pour écrire (dicter en français, parler en coréen, corriger) tiennent sur une ligne. Dans les Statistiques, les tableaux ne coupent plus les mots : ils se font glisser du doigt. | 오늘 화면은 할 일을 먼저 보여 주고, ‘최근 7일’은 맨 아래에 있어요. 주문 화면에서는 동그라미 아래 한 줄이 지금 할 일을 알려 주고, 이메일은 한 번에 하나만 열리며, 글쓰기 도움 버튼 세 개(프랑스어로 말하기, 한국어로 말하기, 고치기)가 한 줄에 들어가요. 통계의 표는 더 이상 단어를 자르지 않아요: 손가락으로 밀어서 봐요.
Les paiements retrouvés tout seuls dans Qonto | Qonto에서 알아서 찾는 결제
La gestion retrouve maintenant toute seule les paiements dans Qonto : versements Tap to Pay, virements avec le numéro de la facture ou le nom du client, sur le compte Qonto et sur celui du Crédit Mutuel. Plus rien à cocher. Seuls les cas à vérifier apparaissent, dans Aujourd'hui et au Rapprochement, avec un bouton pour chacun. | 이제 관리 화면이 Qonto에서 결제를 알아서 찾아요. Tap to Pay 입금, 청구서 번호나 고객 이름이 적힌 이체를 Qonto 계좌와 Crédit Mutuel 계좌에서 찾아요. 더 이상 체크할 것이 없어요. 확인할 경우만 오늘 화면과 대조 화면에 버튼과 함께 나와요.
Notifications sur le téléphone et la tablette | 휴대폰과 태블릿 알림
Une vraie notification du téléphone ou de la tablette, même gestion fermée et écran éteint : nouvelle demande du site, réponse d'un client, paiement reçu, et à 18 h les rappels de retrait à envoyer. Touchez-la : la gestion s'ouvre sur la bonne commande. Le texte reste discret : jamais de nom, de montant ni d'extrait de mail. Pour l'avoir : Paramètres › Notifications › « Recevoir les notifications sur cet appareil », puis « Autoriser » dans Chrome, sur chaque appareil. | 관리 화면이 닫혀 있고 화면이 꺼져 있어도 휴대폰이나 태블릿에 진짜 알림이 와요: 사이트 새 문의, 고객 답장, 결제 완료, 그리고 18시에 보낼 픽업 알림. 알림을 누르면 해당 주문이 열려요. 알림 내용은 짧게: 이름, 금액, 메일 내용은 절대 나오지 않아요. 받으려면 기기마다: 설정 › 알림 › « 이 기기에서 알림 받기 », 그다음 Chrome에서 « 허용 ».
Notifications enregistrées : elles partent vers les appareils abonnés. | 알림 설정을 저장했어요. 등록된 기기로 알림이 가요.
Notifications enregistrées : elles restent éteintes. | 알림 설정을 저장했어요. 알림은 꺼진 채로 있어요.
Assistant personnel | 개인 어시스턴트
Votre assistant personnel (une IA) a relevé ces points pour vous. Touchez « Fait », « À discuter » ou « Plus tard » : votre réponse lui revient. | 개인 어시스턴트(AI)가 확인한 내용이에요. ‘완료’, ‘상의하기’, ‘나중에’를 누르면 답이 어시스턴트에게 전해져요.
Le script de contact@ n'apporte plus rien à l'assistant personnel depuis plus de 24 h : de nouveaux messages ou vos réponses peuvent manquer. Prévenez Olivier. | contact@의 스크립트가 24시간 넘게 개인 어시스턴트에 아무것도 가져오지 않았어요. 새 메시지나 내 답이 빠졌을 수 있어요. Olivier에게 알려 주세요.
D'autres messages attendent : ils arriveront quand vous aurez répondu à ceux-ci. | 다른 메시지가 기다리고 있어요. 이 메시지들에 답하면 도착해요.
Page précédente | 이전 쪽
Page suivante | 다음 쪽
Pages des messages | 메시지 쪽
Tous les messages | 모든 메시지
À discuter | 상의하기
Un mot | 한마디
Un mot (facultatif) | 한마디 (선택)
Votre mot : | 남긴 말:
Ouvrir le document | 문서 열기
Ce message n'existe qu'en français. | 이 메시지는 프랑스어로만 있어요.
Emails | 이메일
Banque | 은행
Achats | 구매
Divers | 기타
Administratif | 행정
Marketing | 마케팅
Ouvrir dans la gestion | 관리 화면에서 열기
Ouvrir la page du site | 사이트 페이지 열기
Ouvrir dans Gmail | Gmail에서 열기
Ouvrir dans le Drive | 드라이브에서 열기
Ouvrir dans Qonto | Qonto에서 열기
Ouvrir sur impots.gouv.fr | impots.gouv.fr에서 열기
Ouvrir sur urssaf.fr | urssaf.fr에서 열기
Ouvrir sur net-entreprises.fr | net-entreprises.fr에서 열기
Ouvrir sur service-public.fr | service-public.fr에서 열기
Ouvrir la fiche Google | 구글 비즈니스 프로필 열기
Ouvrir dans Instagram | Instagram에서 열기
Ouvrir dans Brevo | Brevo에서 열기
Ouvrir dans Stripe | Stripe에서 열기
Ouvrir le lien | 링크 열기
L'assistant personnel a vu que c'est fait : | 개인 어시스턴트가 완료된 것을 확인했어요:
Quand un assistant voit lui-même qu'un point est réglé (un mail parti, une facture rangée), il marque le message « Fait » : il quitte l'accueil, et « Tous les messages » dit ce qu'il a vu. | 어시스턴트가 이미 처리된 일(보낸 메일, 정리된 청구서 등)을 직접 확인하면 메시지를 ‘완료’로 표시해요. 메시지는 첫 화면에서 사라지고, ‘모든 메시지’에서 어시스턴트가 확인한 내용을 볼 수 있어요.
Ce message n'existe plus. | 이 메시지는 더 이상 없어요.
C'est noté : fait. | 알겠어요. 완료로 표시했어요.
C'est noté : à discuter. Votre réponse repart vers l'assistant personnel. | 알겠어요. 상의하기로 표시했어요. 답이 개인 어시스턴트에게 전해져요.
C'est noté : ce message reviendra demain. | 알겠어요. 이 메시지는 내일 다시 보여요.
C'est noté : « À discuter ». Complétez votre question ci-dessous, puis envoyez-la. | 알겠어요. ‘상의하기’로 표시했어요. 아래에 질문을 마저 쓰고 보내세요.
Les messages que l'assistant personnel a relevés pour vous, avec votre réponse : d'abord ceux à discuter, sans réponse ou remis à plus tard, puis les autres, du plus récent au plus ancien. Une réponse se change : touchez une autre touche. Ils sont gardés 12 mois. | 개인 어시스턴트가 확인한 메시지와 내 답이에요. 상의할 것, 답하지 않은 것, 나중으로 미룬 것이 먼저 보이고, 나머지는 최근 것부터 보여요. 답은 바꿀 수 있어요. 다른 버튼을 누르면 돼요. 12개월 동안 보관해요.
Aucun message pour l'instant. | 아직 메시지가 없어요.
Les assistants d'Olivier (IA) qui lisent les emails de l'entreprise écrivent de petits messages dans un onglet Google réservé. Le même script les apporte ici, en haut de « Aujourd'hui », et ajoute vos réponses (« Fait », « À discuter », « Plus tard », votre mot) dans un second onglet, celui des retours. Aucune IA n'écrit dans la gestion ; un message ne change aucune donnée et n'envoie aucun email. Vu par les administrateurs seulement. | 회사 이메일을 읽는 Olivier의 어시스턴트(AI)가 전용 구글 시트 탭에 짧은 메시지를 적어요. 같은 스크립트가 그 메시지를 여기 ‘오늘’ 맨 위로 가져오고, 답(‘완료’, ‘상의하기’, ‘나중에’, 남긴 말)을 두 번째 탭인 답 탭에 더해요. AI는 관리 시스템에 아무것도 쓰지 않아요. 메시지는 어떤 데이터도 바꾸지 않고 이메일도 보내지 않아요. 관리자만 볼 수 있어요.
Messages gardés | 보관 중인 메시지
Sans réponse | 답하지 않은 메시지
Réponses à rapporter | 전달할 답
Dernier passage complet | 마지막으로 끝까지 마친 실행
Dernier contact du script | 스크립트의 마지막 연결
Effacements à reporter dans l'onglet | 시트 탭에 반영할 삭제
Dernier message reçu | 마지막으로 받은 메시지
Arrêter l'assistant personnel | 개인 어시스턴트 끄기
Arrêter l'assistant personnel ? Le bloc disparaît de l'accueil et plus aucun message n'est pris. Les messages déjà reçus sont gardés. | 개인 어시스턴트를 끌까요? 첫 화면에서 사라지고 새 메시지를 받지 않아요. 이미 받은 메시지는 남아 있어요.
Afficher l'assistant personnel sur l'accueil | 첫 화면에 개인 어시스턴트 보이기
Créez d'abord la clé du script, plus bas. | 먼저 아래에서 스크립트 키를 만드세요.
L'assistant personnel est déjà affiché. | 개인 어시스턴트가 이미 켜져 있어요.
L'assistant personnel est déjà arrêté. | 개인 어시스턴트가 이미 꺼져 있어요.
C'est allumé : les messages arrivent en haut de « Aujourd'hui » dès le prochain passage du script. | 켰어요. 다음 스크립트 실행부터 메시지가 ‘오늘’ 맨 위에 보여요.
C'est arrêté : le bloc disparaît de l'accueil et plus aucun message n'est pris. | 껐어요. 첫 화면에서 사라지고 새 메시지를 받지 않아요.
L'assistant personnel sur l'accueil | 첫 화면의 개인 어시스턴트
Bientôt, en haut de « Aujourd'hui », votre assistant personnel (une IA mise en place par Olivier) vous laissera de petits messages sur ce qu'il a relevé, par exemple dans les emails de l'entreprise : une facture à regarder, un colis à retirer, une échéance. Sous chaque message, touchez « Fait », « À discuter » ou « Plus tard », et ajoutez un mot si vous voulez : votre réponse lui revient. « À discuter » ouvre aussi l'assistant de la gestion pour en parler tout de suite. Il reste éteint tant qu'il n'est pas allumé dans Paramètres › Réponses des clients › Assistant personnel. | 곧 ‘오늘’ 맨 위에 개인 어시스턴트(Olivier가 마련한 AI)가 확인한 내용을 짧은 메시지로 남겨요. 예를 들면 회사 이메일에서 본 확인할 청구서, 찾아갈 택배, 다가오는 기한이에요. 메시지마다 ‘완료’, ‘상의하기’, ‘나중에’를 누르고 원하면 한마디를 남기세요. 답이 어시스턴트에게 전해져요. ‘상의하기’를 누르면 관리 시스템의 어시스턴트가 열려서 바로 이야기할 수 있어요. 설정 › 고객 답장 › 개인 어시스턴트에서 켜기 전까지는 꺼져 있어요.
Un son pour chaque nouvelle commande | 새 주문마다 알림음
Quand une commande arrive par le site pendant que la gestion est ouverte, un petit carillon joyeux sonne et un bandeau l'annonce en bas de l'écran ; « Voir » ouvre la commande. Sur le téléphone, touchez une fois la page pour que le son soit permis. Pour le couper sur un appareil : Paramètres › Son des nouvelles commandes. | 관리 화면이 열려 있을 때 사이트로 주문이 들어오면 짧고 기분 좋은 소리가 나고, 화면 아래 알림 띠가 알려 줘요. « 보기 »를 누르면 주문이 열려요. 휴대폰에서는 소리가 나도록 페이지를 한 번 눌러 주세요. 기기별로 끄려면: 설정 › 새 주문 알림음.
L'accusé de réception automatique | 자동 접수 확인 메일
Chaque nouvelle commande, arrivée par le site ou saisie ici après un appel, envoie toute seule au client un mail court : Madame Cho a bien reçu sa commande et revient très vite vers lui. Vous n'avez rien à toucher ; le mail est rangé dans les Échanges de la commande. Pour l'arrêter : Paramètres › Demandes du site. | 사이트로 왔든 전화 후 여기서 입력했든, 새 주문마다 고객에게 짧은 메일이 자동으로 가요. Madame Cho가 주문을 잘 받았고 곧 연락드린다는 내용이에요. 아무것도 누르지 않아도 되고, 메일은 주문의 대화 기록에 들어가요. 끄려면: 설정 › 사이트 문의.
Les photos des clients | 고객 사진
À côté du nom des clients, la photo de leur compte Google, comme dans Gmail. Un client ne veut pas de la sienne : sur sa fiche, « Photo du client » › « Masquer la photo ». | 고객 이름 옆에 Gmail처럼 고객의 구글 계정 사진이 보여요. 사진을 원하지 않는 고객은 고객 정보에서 « 고객 사진 » › « 사진 숨기기 »를 누르세요.
La photo vient du compte Google du client, telle que Gmail la montre dans contact@ (photo qu'il a rendue publique, ou fiche contact de contact@). Elle est revue chaque mois. Si le client ne veut pas qu'elle apparaisse, « Masquer la photo ». | 사진은 고객의 구글 계정에서 와요. contact@의 Gmail에 보이는 그대로예요(고객이 공개한 사진, 또는 contact@의 연락처 사진). 매달 다시 확인해요. 고객이 사진이 보이는 걸 원하지 않으면 « 사진 숨기기 »를 누르세요.
Pas de photo trouvée : le client n'a pas de photo publique sur son compte Google, ou il n'utilise pas Google. On cherche de nouveau chaque semaine. Si le client ne veut pas qu'elle apparaisse, « Masquer la photo ». | 사진을 찾지 못했어요. 고객의 구글 계정에 공개 사진이 없거나, 고객이 구글을 쓰지 않아요. 매주 다시 찾아봐요. 고객이 사진이 보이는 걸 원하지 않으면 « 사진 숨기기 »를 누르세요.
Pas encore cherchée : le script de contact@ passe une fois par jour. Si le client ne veut pas qu'elle apparaisse, « Masquer la photo ». | 아직 찾아보지 않았어요. contact@의 스크립트는 하루에 한 번 실행돼요. 고객이 사진이 보이는 걸 원하지 않으면 « 사진 숨기기 »를 누르세요.
Photo masquée : elle n'est plus affichée ni cherchée pour ce client. Si le client ne veut pas qu'elle apparaisse, « Masquer la photo ». | 사진을 숨겼어요. 이 고객의 사진은 더 이상 보이지 않고 찾지도 않아요. 고객이 사진이 보이는 걸 원하지 않으면 « 사진 숨기기 »를 누르세요.
# Plages de retrait (spécification 007, 27/11/2026)
Plages de retrait | 픽업 시간대
Plage horaire | 픽업 시간대
Libre | 여유
Complète | 꽉 참
Fermée | 닫힘
Fermer | 닫기
Maximum | 최대 인원
maximum du jour | 이날만 최대 인원 변경
Retraits au plus | 최대 픽업 수
Retraits | 픽업
Retraits au plus par plage | 시간대별 최대 픽업 수
Heure précise | 정확한 시간
Heure précise (facultatif) | 정확한 시간 (선택)
Seulement si vous avez convenu d'une heure avec le client. | 고객과 시간을 정했을 때만 적어요.
Voir les plages | 시간대 보기
De 9 h à 10 h 30 | 9:00–10:30
De 10 h 30 à 12 h | 10:30–12:00
De 12 h à 14 h | 12:00–14:00
De 14 h à 16 h | 14:00–16:00
De 16 h à 18 h | 16:00–18:00
De 18 h à 19 h | 18:00–19:00
Une demande ou une proposition ne prend pas de place. | 문의나 견적은 자리를 차지하지 않아요.
Une plage complète ou fermée n'est plus proposée sur le site ; dans la gestion, vous pouvez toujours y mettre une commande. | 꽉 찼거나 닫힌 시간대는 사이트에 더 이상 나오지 않아요. 관리 화면에서는 그래도 주문을 넣을 수 있어요.
Six plages du lundi au samedi : 9 h – 10 h 30, 10 h 30 – 12 h, 12 h – 14 h, 14 h – 16 h, 16 h – 18 h, 18 h – 19 h. Pas de retrait le dimanche ni le 24 décembre. | 월요일부터 토요일까지 픽업 시간대 6개: 9:00–10:30, 10:30–12:00, 12:00–14:00, 14:00–16:00, 16:00–18:00, 18:00–19:00. 일요일과 12월 24일에는 픽업이 없어요.
Quand une plage atteint ce nombre de retraits confirmés, le site ne la propose plus. Une demande ou une proposition ne prend pas de place. | 시간대의 확정된 픽업이 이 수에 닿으면 사이트에 더 이상 나오지 않아요. 문의나 견적은 자리를 차지하지 않아요.
Pour un jour précis (fermer une plage, ou changer son maximum) : Agenda › le jour › Plages de retrait. | 특정한 날(시간대 닫기, 최대 인원 바꾸기)은 일정 › 그날 › 픽업 시간대에서 해요.
Le dimanche, Madame Cho est fermée : le site ne propose aucune plage. Un cas particulier convenu par téléphone se saisit dans « Nouvelle commande ». | 일요일은 Madame Cho가 쉬어요. 사이트에 픽업 시간대가 나오지 않아요. 전화로 정한 특별한 경우는 « 새 주문 »에서 입력해요.
Jour fermé au public : le site ne propose aucune plage. | 영업하지 않는 날이에요. 사이트에 픽업 시간대가 나오지 않아요.
Le dimanche, Madame Cho est fermée au public : à garder seulement pour un cas particulier convenu par téléphone. | 일요일은 Madame Cho가 쉬어요. 전화로 정한 특별한 경우에만 두세요.
Ce jour est fermé au public (pas de retrait le 24 décembre). | 영업하지 않는 날이에요 (12월 24일에는 픽업이 없어요).
Vérifiez avec le client, ou changez la plage. | 고객과 확인하거나 시간대를 바꾸세요.
Commande confirmée. | 주문을 확정했어요.
Choisissez un maximum entre 1 et 20. | 최대 인원은 1에서 20 사이로 정해요.
Choisissez un nombre de retraits entre 1 et 20. | 픽업 수는 1에서 20 사이로 정해요.
Indiquez le prix TTC, vérifiez le jour et la plage horaire du retrait dans la commande, puis envoyez. | 가격(부가세 포함)을 적고, 주문의 픽업 날짜와 시간대를 확인한 뒤 보내요.
changer le jour ou la plage en haut | 위에서 날짜나 시간대 바꾸기
Les plages de retrait | 픽업 시간대
Le site propose maintenant six plages de retrait, du lundi au samedi : 9 h – 10 h 30, 10 h 30 – 12 h, 12 h – 14 h, 14 h – 16 h, 16 h – 18 h et 18 h – 19 h. Plusieurs clients peuvent venir dans la même plage, jusqu'à 5 retraits confirmés ; ensuite le site ne la propose plus. Dans l'Agenda, touchez un jour : « Plages de retrait » montre « 2 sur 5 » pour chaque plage, et vous pouvez la fermer, la rouvrir ou changer son maximum. Le maximum de tous les jours se règle dans Paramètres › Retraits. Le dimanche, plus de retrait sur le site. Sous chaque plage, vous voyez les noms des clients. Une plage complète ou fermée ne se confirme qu'en cochant « Confirmer quand même », seulement si c'est convenu avec le client. | 이제 사이트에서 월요일부터 토요일까지 픽업 시간대 6개를 고를 수 있어요: 9:00–10:30, 10:30–12:00, 12:00–14:00, 14:00–16:00, 16:00–18:00, 18:00–19:00. 한 시간대에 여러 고객이 올 수 있고, 확정된 픽업이 5명이 되면 사이트에 더 이상 나오지 않아요. 일정에서 날짜를 누르면 « 픽업 시간대 »에 시간대마다 ‘2명 / 최대 5명’처럼 보이고, 시간대를 닫거나 다시 열거나 최대 인원을 바꿀 수 있어요. 모든 날의 최대 인원은 설정 › 픽업에서 정해요. 일요일에는 이제 사이트에서 픽업을 고를 수 없어요. 시간대마다 아래에 고객 이름이 보여요. 꽉 찼거나 닫힌 시간대는 ‘그래도 확정’에 체크해야만 확정돼요. 고객과 이미 정한 경우에만 쓰세요.
# Audit n° 10 (28/11/2026) : confirmer, plages, exceptions convenues avec le client
Pas encore confirmée : choisissez le jour et la plage horaire du retrait. | 아직 확정하지 않았어요. 픽업 날짜와 시간대를 고르세요.
Pas encore confirmée. | 아직 확정하지 않았어요.
Changez la plage, ou cochez « Confirmer quand même » si c'est convenu avec le client. | 시간대를 바꾸거나, 고객과 이미 정한 경우라면 « 그래도 확정 »에 체크하세요.
Commande confirmée, en exception convenue avec le client : envoyez-lui la confirmation et ajoutez le retrait à votre agenda. | 고객과 정한 예외로 주문을 확정했어요. 고객에게 확정 이메일을 보내고 픽업을 캘린더에 추가하세요.
Étape non changée. | 단계를 바꾸지 않았어요.
Le retrait n'a pas de jour ni de plage horaire. | 픽업 날짜와 시간대가 없어요.
Pour confirmer, changez d'abord le jour ou la plage (« Modifier la commande »), ou cochez « Confirmer quand même » sous « Changer l'étape à la main » si c'est convenu avec le client. | 확정하려면 먼저 날짜나 시간대를 바꾸거나 (« 주문 수정 »), 고객과 이미 정한 경우라면 « 단계 직접 바꾸기 » 아래의 « 그래도 확정 »에 체크하세요.
Le retrait n'a pas encore de plage horaire. | 픽업 시간대가 아직 없어요.
Confirmer en haut | 위에서 확정하기
Confirmer quand même si la plage est complète ou fermée (exception convenue avec le client) | 시간대가 꽉 찼거나 닫혀 있어도 확정 (고객과 정한 예외)
Confirmer quand même (exception convenue avec le client) | 그래도 확정 (고객과 정한 예외)
Exception convenue avec le client : enregistrer quand même | 고객과 정한 예외: 그래도 저장
Seulement si vous avez convenu d'une heure avec le client : la plage suit l'heure. | 고객과 시간을 정했을 때만 적어요. 시간대는 이 시간에 맞춰져요.
La plage suit l'heure. | 시간대는 정확한 시간에 맞춰져요.
Rien n'est enregistré. | 아무것도 저장하지 않았어요.
Changez le jour ou la plage, ou cochez « Exception convenue avec le client » sous la plage. | 날짜나 시간대를 바꾸거나, 시간대 아래의 « 고객과 정한 예외 »에 체크하세요.
Plus d'acompte pour une nouvelle commande : le client paie tout au retrait. | 새 주문에는 이제 선금이 없어요. 고객은 픽업 때 전부 내요.
Rien n'a été changé. | 아무것도 바꾸지 않았어요.
À faire maintenant : le retrait a changé, prévenez le client en renvoyant la confirmation (ci-dessous). | 지금 할 일: 픽업이 바뀌었어요. 아래에서 확정 이메일을 다시 보내 고객에게 알려 주세요.
Le retrait déjà confirmé est maintenu. | 이미 확정된 픽업은 그대로예요.
Une indispo la touche encore : le site ne la propose pas. | 하지만 예약 불가와 겹쳐서 사이트에는 나오지 않아요.
Dépassée | 초과
En attente, sans place prise : | 대기 중 (자리 차지 안 함):
À préciser | 정해야 함
Retraits confirmés sans plage ni heure : ouvrez la commande et choisissez sa plage avec le client. | 시간대도 시간도 없는 확정된 픽업이에요. 주문을 열고 고객과 시간대를 정하세요.
Une plage complète ou fermée n'est plus proposée sur le site ; dans la gestion, vous pouvez toujours y mettre une commande, en exception convenue avec le client. | 꽉 찼거나 닫힌 시간대는 사이트에 더 이상 나오지 않아요. 관리 화면에서는 고객과 정한 예외로 그래도 주문을 넣을 수 있어요.
Fermer une plage ou baisser son maximum n'annule aucun retrait déjà confirmé. | 시간대를 닫거나 최대 인원을 줄여도 이미 확정된 픽업은 취소되지 않아요.
Plus d'acompte | 선금 없음
Madame Cho ne demande plus d'acompte : la proposition n'a plus de case « Acompte », et le site n'en parle plus. Le client paie le prix complet. Une commande qui avait déjà un acompte le garde. | 이제 Madame Cho는 선금을 받지 않아요. 견적에 « 선금 » 칸이 없고, 사이트에도 더 이상 나오지 않아요. 고객은 전체 가격을 내요. 이미 선금이 있던 주문은 그대로 남아요.
# Paiement en ligne (spécification 006, 28/11/2026 ; par Stripe, spécification 012, 07/12/2026)
Paiement en ligne | 온라인 결제
Paiements en ligne | 온라인 결제
Renvoyer le reçu | 영수증 다시 보내기
Envoyer le reçu | 영수증 보내기
J'ai remboursé dans Stripe | Stripe에서 환불했어요
En ligne | 온라인
Payé en ligne | 온라인 결제 완료
Paiement reçu | 결제 받음
Paiement non abouti | 결제 안 됨
Page de paiement à fermer | 닫을 결제 페이지
Page de paiement | 결제 페이지
Reçu pas parti | 영수증 안 나감
Remboursement noté | 환불 기록
Ouvert, pas encore payé | 열림, 아직 미결제
Paiement en cours | 결제 중
Paiement à vérifier | 결제 확인 필요
carte bancaire | 카드
Stripe (paiement en ligne) | Stripe (온라인 결제)
Paiements | 결제 건수
Payé TTC | 결제 금액 (부가세 포함)
Frais estimés | 예상 수수료
Versé par Stripe | Stripe 입금액
Stripe verse les paiements quelques jours plus tard, frais déduits. L'écart entre « Payé » et « Versé » n'est pas exactement les frais : il compte aussi les remboursements, les versements à cheval sur deux mois et le délai du premier versement. Les frais réels sont dans le tableau de bord de Stripe. Les versements viennent de la dernière lecture de Qonto. | Stripe는 며칠 뒤에 수수료를 빼고 결제 금액을 입금해요. « 결제 금액 »과 « Stripe 입금액 »의 차이가 정확히 수수료는 아니에요. 환불, 두 달에 걸친 입금, 첫 입금까지 걸리는 시간도 들어가요. 실제 수수료는 Stripe 대시보드에 있어요. 입금 내역은 마지막으로 읽은 Qonto에서 가져와요.
(payée deux fois). | (두 번 결제됨).
(payée en ligne puis annulée : Madame Cho ne garde rien). | (온라인 결제 후 취소됨: Madame Cho는 아무것도 받지 않아요).
Ouvrez Stripe (dashboard.stripe.com) avec le compte de Madame Cho › Paiements › cherchez la référence de la commande › touchez le paiement › « Rembourser » › montant entier › confirmez. Puis revenez ici et touchez « J'ai remboursé dans Stripe ». | Madame Cho 계정으로 Stripe(dashboard.stripe.com)를 열고 › Paiements(결제) › 주문 번호로 검색 › 결제를 누르고 › « Rembourser »(환불) › 전체 금액 › 확인하세요. 그다음 여기로 돌아와 « Stripe에서 환불했어요 »를 누르세요.
Le reçu n'est pas parti (souci d'envoi). | 영수증이 나가지 않았어요 (발송 문제).
Pas d'email pour ce client : pas de reçu automatique. | 이 고객은 이메일이 없어서 자동 영수증이 없어요.
Reçu en cours d'envoi. | 영수증 보내는 중이에요.
Fermer la page de paiement | 결제 페이지 닫기
Fermer cette page de paiement ? Le client ne pourra plus payer avec. | 이 결제 페이지를 닫을까요? 고객이 더 이상 이 페이지로 결제할 수 없어요.
Changer le lien | 링크 바꾸기
Changer le lien « Payer en ligne » ? L'ancien lien ne marchera plus : renvoyez ensuite la confirmation, ou copiez le nouveau lien. | « Payer en ligne » 링크를 바꿀까요? 예전 링크는 더 이상 쓸 수 없어요. 그다음 확정 이메일을 다시 보내거나 새 링크를 복사하세요.
Lien changé : l'ancien ne marche plus. Renvoyez la confirmation au client, ou copiez le nouveau lien. | 링크를 바꿨어요. 예전 링크는 더 이상 쓸 수 없어요. 고객에게 확정 이메일을 다시 보내거나 새 링크를 복사하세요.
Lien changé, mais le client venait de payer : le paiement est noté. | 링크를 바꿨지만 고객이 방금 결제했어요. 결제를 기록했어요.
Lien changé : l'ancien ne marche plus. La page de paiement déjà ouverte n'a pas pu être fermée (Stripe ne répond pas) : fermez-la ci-dessous dans un moment. | 링크를 바꿨어요. 예전 링크는 더 이상 쓸 수 없어요. 이미 열린 결제 페이지는 닫지 못했어요 (Stripe가 응답하지 않아요). 잠시 뒤에 아래에서 닫으세요.
Lien « Payer en ligne » du client changé : l'ancien ne marche plus | 고객의 « Payer en ligne » 링크를 바꿨어요. 예전 링크는 더 이상 쓸 수 없어요
Le client peut aussi payer au retrait ou par virement, sauf une bûche, qui se paie d'avance : le mail le dit. Le bouton ouvre une page de paiement de Stripe quand le client le touche, au prix du moment ; il ne sert plus une fois la commande payée, annulée ou remise. | 고객은 픽업 때나 이체로도 결제할 수 있지만, 뷔슈는 미리 결제해요. 이메일에 그렇게 적혀 있어요. 고객이 버튼을 누르면 그때의 가격으로 Stripe 결제 페이지가 열려요. 주문이 결제, 취소, 픽업 완료되면 더 이상 쓸 수 없어요.
Cette page de paiement n'est plus ouverte : rechargez la page. | 이 결제 페이지는 더 이상 열려 있지 않아요. 페이지를 새로 고치세요.
Trop tard : le client venait de payer. Le paiement est noté. | 늦었어요. 고객이 방금 결제했어요. 결제를 기록했어요.
Page de paiement fermée : le client ne peut plus payer avec. | 결제 페이지를 닫았어요. 고객이 더 이상 이 페이지로 결제할 수 없어요.
Pas de paiement en ligne à reprendre : rechargez la page. | 다시 처리할 온라인 결제가 없어요. 페이지를 새로 고치세요.
Reçu envoyé au client. Une copie arrive dans contact@madamecho.com. | 고객에게 영수증을 보냈어요. 사본이 contact@madamecho.com으로 와요.
Le reçu n'est pas parti : réessayez dans un moment. | 영수증이 나가지 않았어요. 잠시 뒤에 다시 해 보세요.
Remboursement noté. | 환불을 기록했어요.
Rien à rembourser sur cette commande : rechargez la page. | 이 주문은 환불할 것이 없어요. 페이지를 새로 고치세요.
Confirmation envoyée au client. | 고객에게 확정 이메일을 보냈어요.
Une copie arrive dans contact@madamecho.com. | 사본이 contact@madamecho.com으로 와요.
Confirmation envoyée au client, avec le bouton « Payer en ligne ». | 고객에게 « Payer en ligne » 버튼과 함께 확정 이메일을 보냈어요.
Elle est partie sans le bouton « Payer en ligne », qui n'a pas pu être ajouté. | « Payer en ligne » 버튼을 넣지 못해서 버튼 없이 보냈어요.
Une page de paiement en ligne n'a pas pu être fermée (Stripe ne répond pas) : rien n'a été supprimé, réessayez dans un moment. | 온라인 결제 페이지를 닫지 못했어요 (Stripe가 응답하지 않아요). 아무것도 삭제하지 않았어요. 잠시 뒤에 다시 해 보세요.
Le client a payé en ligne : la commande reste pour les comptes. | 고객이 온라인으로 결제했어요. 회계를 위해 주문을 남겨 둬요.
Annulez-la plutôt. | 대신 취소하세요.
Plusieurs paiements en ligne : remboursez chacun d'eux dans Stripe. | 온라인 결제가 여러 건이에요. Stripe에서 하나씩 모두 환불하세요.
Pas de reçu tant que le paiement n'est pas vérifié. | 결제를 확인하기 전에는 영수증이 나가지 않아요.
Le reçu est déjà en cours d'envoi. | 영수증을 이미 보내는 중이에요.
Commande remise (payée en ligne). | 전달 완료로 기록했어요 (온라인 결제됨).
Pensez à proposer un avis Google au client. | 고객에게 구글 리뷰를 부탁해 보세요.
Cette commande est payée en ligne : le paiement ne se change pas à la main. | 온라인으로 결제된 주문이에요. 결제는 직접 바꿀 수 없어요.
Pour un remboursement, voyez le cadre « Paiement en ligne ». | 환불은 « 온라인 결제 » 칸을 보세요.
Reçu du paiement en ligne pas confirmé : regardez dans les Échanges s'il est parti, sinon touchez « Envoyer le reçu » dans « Paiement en ligne ». | 온라인 결제 영수증 발송이 확인되지 않았어요. 주고받은 메일에서 나갔는지 보고, 안 나갔으면 « 온라인 결제 »에서 « 영수증 보내기 »를 누르세요.
Rien n'a été retiré. | 아무것도 해제하지 않았어요.
Paiement en ligne à vérifier : montant différent de celui de la commande | 온라인 결제 확인 필요: 주문 금액과 달라요
Paiement en ligne à vérifier : Stripe annonce un paiement dans une autre devise ou du mode test. | 온라인 결제 확인 필요: Stripe가 다른 통화나 테스트 모드의 결제를 알려 왔어요.
Rien n'a été noté payé ni confirmé : regardez le paiement dans Stripe, appelez le client si besoin, puis notez le paiement à la main. | 결제 완료나 확정으로 적지 않았어요. Stripe에서 결제를 확인하고, 필요하면 고객에게 전화한 뒤 직접 결제를 적으세요.
Confirmée : payée en ligne sur le site | 확정: 사이트에서 온라인 결제됨
payée en ligne sur le site | 사이트에서 온라인 결제됨
Plage dépassée par une commande payée en ligne | 온라인 결제 주문으로 시간대 인원 초과
Payée en ligne sur une plage devenue complète entre-temps. | 그사이 꽉 찬 시간대에 온라인 결제가 들어왔어요.
Bûches du jour dépassées par une commande payée en ligne | 온라인 결제 주문으로 하루 뷔슈 수 초과
Payée en ligne au-delà du nombre de bûches du jour. | 하루 뷔슈 수를 넘어서 온라인 결제가 들어왔어요.
Appelez le client si besoin. | 필요하면 고객에게 전화하세요.
Reçu du paiement en ligne pas parti : à renvoyer depuis la commande | 온라인 결제 영수증이 나가지 않았어요. 주문에서 다시 보내세요
(effacé) | (삭제됨)
Les clients paient en ligne, par carte bancaire, Apple Pay ou Google Pay, grâce à Stripe : sur le site, en réservant les gâteaux de la carte (une commande avec une bûche se réserve seulement ainsi), ou par le bouton « Payer en ligne » du mail de confirmation. La gestion peut seulement ouvrir une page de paiement et la fermer : ni remboursement, ni virement. Rien n'est proposé aux clients tant que les interrupteurs sont éteints. | 고객은 Stripe로 온라인 결제(카드, Apple Pay, Google Pay)를 해요. 사이트에서 메뉴의 케이크를 예약하면서 결제하거나(뷔슈가 든 주문은 이렇게만 예약돼요), 확정 이메일의 « Payer en ligne » 버튼으로 결제해요. 관리 화면은 결제 페이지를 열고 닫는 것만 할 수 있어요. 환불도 이체도 하지 않아요. 스위치가 꺼져 있는 동안에는 고객에게 아무것도 보이지 않아요.
Clé limitée de Stripe | Stripe 제한 키
Remplacer la clé limitée | 제한 키 바꾸기
Gardée hors du site, jamais réaffichée. | 사이트 밖에 보관되고 다시 보이지 않아요.
Vérifier et enregistrer | 확인하고 저장
Clé secrète de signature | 서명 비밀 키
Remplacer la clé secrète de signature | 서명 비밀 키 바꾸기
Interrupteur et réglages | 스위치와 설정
Les interrupteurs s'allument une fois la clé et la clé secrète de signature enregistrées ; « Réserver et payer » attend aussi le nombre de bûches par jour. | 키와 서명 비밀 키를 저장하면 스위치를 켤 수 있어요. « Réserver et payer »는 하루 뷔슈 수도 적어야 켜져요.
« Réserver et payer » sur le site, pour les gâteaux de la carte | 사이트의 « Réserver et payer » (메뉴의 케이크)
Bouton « Payer en ligne » dans le mail de confirmation | 확정 이메일의 « Payer en ligne » 버튼
« Réserver et payer » attend aussi que les demandes du site s'enregistrent dans la gestion. | « Réserver et payer »는 사이트 문의가 관리 화면에 저장되어야 작동해요.
Bûches au plus par jour de retrait | 픽업 날 하루 최대 뷔슈 수
Montant minimum (€) | 최소 금액 (€)
Place retenue pendant le paiement (minutes) | 결제하는 동안 자리 잡아 두는 시간 (분)
Frais estimés : pourcentage | 예상 수수료: 퍼센트
Frais estimés : fixe par paiement (€) | 예상 수수료: 결제당 고정 (€)
Le nombre de bûches compte celles des retraits confirmés et des paiements en cours ; au-delà, le site ne propose plus de réserver de bûche pour ce jour-là (les autres gâteaux ne sont pas comptés). Le barème sert seulement à estimer les frais de chaque paiement ; les frais réels sont dans le tableau de bord de Stripe. | 뷔슈 수에는 확정된 픽업과 결제 중인 주문의 뷔슈가 들어가요. 그 수를 넘으면 그날은 사이트에서 뷔슈 예약을 받지 않아요(다른 케이크는 세지 않아요). 요율은 결제마다 수수료를 어림하는 데만 써요. 실제 수수료는 Stripe 대시보드에 있어요.
Couper le paiement en ligne | 온라인 결제 끄기
Couper le paiement en ligne ? Ni le site ni le bouton des mails ne proposent plus de payer ; les pages de paiement déjà ouvertes restent suivies jusqu'à leur fin. | 온라인 결제를 끌까요? 사이트와 이메일 버튼에서 더 이상 결제를 받지 않아요. 이미 열린 결제 페이지는 끝날 때까지 계속 확인해요.
Effacer les clés de Stripe | Stripe 키 지우기
Effacer la clé et la clé secrète de Stripe de la gestion ? Le paiement en ligne s'éteint. | 관리 화면에서 Stripe 키와 서명 비밀 키를 지울까요? 온라인 결제가 꺼져요.
Clé non enregistrée : elle a plus de droits que nécessaire. Dans Stripe, créez une clé limitée avec seulement « Checkout Sessions » sur « Écrire », tout le reste sur « Aucune », puis collez-la ici ; supprimez l'autre clé dans Stripe. | 키를 저장하지 않았어요. 필요한 것보다 권한이 많아요. Stripe에서 « Checkout Sessions »만 « 쓰기 », 나머지는 모두 « 없음 »으로 둔 제한 키를 새로 만들어 여기에 붙여 넣고, 원래 키는 Stripe에서 삭제하세요.
Clé de Stripe vérifiée et enregistrée. | Stripe 키를 확인하고 저장했어요.
Clé secrète de signature enregistrée : Stripe peut prévenir la gestion à chaque paiement. | 서명 비밀 키를 저장했어요. 이제 결제가 있을 때마다 Stripe가 관리 화면에 알려 줘요.
Des pages de paiement sont encore ouvertes : touchez d'abord « Couper le paiement en ligne », puis revenez dans une heure. Rien n'a été effacé. | 아직 열린 결제 페이지가 있어요. 먼저 « 온라인 결제 끄기 »를 누르고 한 시간 뒤에 다시 오세요. 아무것도 지우지 않았어요.
Clés de Stripe effacées. Supprimez aussi la clé dans Stripe (dashboard.stripe.com/apikeys). | Stripe 키를 지웠어요. Stripe(dashboard.stripe.com/apikeys)에서도 키를 삭제하세요.
Paiement en ligne coupé. Les pages de paiement déjà ouvertes restent suivies jusqu'à leur fin, et leurs reçus partent. | 온라인 결제를 껐어요. 이미 열린 결제 페이지는 끝날 때까지 계속 확인하고, 영수증도 나가요.
Paiement en ligne coupé. | 온라인 결제를 껐어요.
Rien n'a été changé : bûches par jour entre 1 et 500, place retenue entre 30 et 60 minutes, minimum entre 1 et 1 000 €, pourcentage entre 0 et 10, fixe entre 0 et 5 €. | 바뀐 것은 없어요. 하루 뷔슈 수는 1~500, 자리 잡아 두는 시간은 30~60분, 최소 금액은 1~1 000 €, 퍼센트는 0~10, 고정 수수료는 0~5 €예요.
L'interrupteur reste éteint : donnez d'abord le nombre de bûches au plus par jour. | 스위치는 꺼진 채로 있어요. 먼저 하루 최대 뷔슈 수를 적으세요.
L'interrupteur reste éteint tant que la clé et la clé secrète de Stripe ne sont pas enregistrées. | Stripe 키와 서명 비밀 키를 저장할 때까지 스위치는 꺼진 채로 있어요.
Paiement en ligne : clé limitée de Stripe enregistrée | 온라인 결제: Stripe 제한 키 저장
Paiement en ligne : clé limitée de Stripe enregistrée (avec plus de droits que nécessaire) | 온라인 결제: Stripe 제한 키 저장 (필요한 것보다 권한이 많음)
Paiement en ligne : clé secrète des notifications de Stripe enregistrée | 온라인 결제: Stripe 알림 서명 비밀 키 저장
Paiement en ligne : clés de Stripe effacées, interrupteur éteint | 온라인 결제: Stripe 키 삭제, 스위치 꺼짐
Paiement en ligne coupé (interrupteur éteint) | 온라인 결제 끔 (스위치 꺼짐)
Paiement en ligne : « Réserver et payer » allumé | 온라인 결제: « Réserver et payer » 켬
Paiement en ligne : « Réserver et payer » éteint | 온라인 결제: « Réserver et payer » 끔
Paiement en ligne : bouton « Payer en ligne » du mail de confirmation allumé | 온라인 결제: 확정 이메일의 « Payer en ligne » 버튼 켬
Paiement en ligne : bouton « Payer en ligne » du mail de confirmation éteint | 온라인 결제: 확정 이메일의 « Payer en ligne » 버튼 끔
L'offre Duo de bûches | 뷔슈 듀오 할인
Le site annonce votre offre Duo de bûches, sur l'accueil et sur les deux fiches : 78 € les deux bûches 5–6 personnes, 88 € une de chaque taille, 98 € les deux bûches 7–8 personnes, parfums au choix, pour les commandes passées jusqu'au 21 décembre inclus. La remise se fait toute seule, sur le site comme dans la gestion pour une commande notée par téléphone : elle apparaît sur la commande, dans les mails au client et sur la page de paiement. Dans « Nouvelle commande » et « Modifier la commande », le cadre « Montant » montre maintenant le montant avant d'enregistrer. Une commande garde l'offre du jour où elle a été passée. | 사이트 첫 화면과 뷔슈 두 페이지에 뷔슈 듀오 할인이 나와요: 5–6인용 뷔슈 두 개 78 €, 크기별로 하나씩 88 €, 7–8인용 뷔슈 두 개 98 €, 맛은 자유롭게 고를 수 있고, 12월 21일까지 받은 주문에 적용돼요. 할인은 사이트에서도, 전화로 받아 관리에 적은 주문에서도 자동으로 들어가요. 주문 화면, 고객에게 가는 이메일, 결제 페이지에 나와요. ‘새 주문’과 ‘주문 수정’에서는 이제 ‘금액’ 칸이 저장하기 전에 금액을 보여 줘요. 주문은 받은 날의 할인을 그대로 가져가요.
Le paiement en ligne | 온라인 결제
Les clients peuvent payer en ligne, par carte bancaire, Apple Pay ou Google Pay, grâce à Stripe. Sur le site, les gâteaux de la carte, sans personnalisation, se réservent en payant : la commande arrive déjà confirmée et payée, avec sa plage, et le client reçoit tout seul la confirmation qui vaut reçu : rien à lui répondre. Une commande avec une bûche se réserve seulement ainsi ; vous choisissez le nombre de bûches au plus par jour. Quand vous confirmez une autre commande, le mail de confirmation peut porter un bouton « Payer en ligne » (case cochée d'office). Le paiement en ligne reste éteint tant qu'il n'est pas allumé dans Paramètres › Paiement en ligne. | 고객이 Stripe로 온라인 결제(카드, Apple Pay, Google Pay)를 할 수 있어요. 사이트에서는 맞춤 내용 없는 메뉴의 케이크를 결제하면서 예약해요. 주문은 시간대와 함께 이미 확정·결제된 상태로 들어오고, 고객은 영수증이 되는 확정 이메일을 자동으로 받아요. 답장할 것은 없어요. 뷔슈가 든 주문은 이렇게만 예약되고, 하루 최대 뷔슈 수는 직접 정해요. 다른 주문을 확정할 때는 확정 이메일에 « Payer en ligne » 버튼을 넣을 수 있어요(미리 체크되어 있어요). 온라인 결제는 설정 › 온라인 결제에서 켜기 전까지 꺼져 있어요.
# Historique de la spécification 006 (liens de paiement de Qonto, jamais allumés) : textes gardés pour les événements déjà écrits
Paiement en ligne : abonnement aux notifications de Qonto activé | 온라인 결제: Qonto 알림 구독 켬
Paiement en ligne : droits des liens demandés à Qonto | 온라인 결제: Qonto에 링크 권한 요청
Paiement en ligne : droits des liens plus demandés | 온라인 결제: 링크 권한 요청 안 함
Paiement en ligne coupé (notifications retirées, interrupteurs éteints) | 온라인 결제 끔 (알림 해제, 스위치 꺼짐)
Paiement en ligne : Qonto n'a pas confirmé le retrait de l'abonnement aux notifications (à retirer dans le portail développeurs de Qonto) | 온라인 결제: Qonto가 알림 구독 해제를 확인해 주지 않았어요 (Qonto 개발자 포털에서 해제하세요)
# Qonto (Paramètres), textes de la mise en place
Portail développeurs de Qonto, compte de Youngmi : application « Gestion Madame Cho », cas d'usage « Automate your business operations », accès OAuth 2.0. | Qonto 개발자 포털, Youngmi 계정: « Gestion Madame Cho » 앱, 사용 사례 « Automate your business operations », OAuth 2.0 접근.
Droits : organization.read, client_invoices.read et offline_access ; rien d'autre. | 권한: organization.read, client_invoices.read, offline_access. 그 밖에는 없어요.
Adresse de retour (Redirect URI) : | 돌아올 주소 (Redirect URI):
Collez ici le Client ID et le Client Secret de Production. Le secret est gardé hors du site et jamais réaffiché. | 여기에 Production의 Client ID와 Client Secret을 붙여 넣으세요. 비밀 키는 사이트 밖에 보관되고 다시 보이지 않아요.
Aucun compte bancaire (facturation seulement) | 은행 계좌 없음 (청구서만)
Reliez cet espace à nouveau bientôt : Qonto demande de redonner l'accord tous les 90 jours. | 곧 이 공간을 다시 연결하세요. Qonto는 90일마다 다시 동의해 달라고 해요.
TXT;
}

/* ---------- Dates, heures, durées ---------- */
/** « 06/11/2026 à 21 h 09 », « 02/09/2026 », « dimanche 1 novembre », « 6 novembre 2026 », « dim. 1 nov. » → coréen. */
/* ---------- Paiement en ligne (spécification 006, 28/11/2026) ---------- */
/** Les moyens nommés dans l'historique du paiement en ligne (carte bancaire chez Stripe, et MOYENS en minuscules pour « Payée deux fois »). */
const KO_PAIEMENT_MOYENS = ['carte bancaire' => '카드', 'Apple Pay' => 'Apple Pay', 'PayPal' => 'PayPal', 'iDEAL' => 'iDEAL', 'virement' => '계좌 이체',
                            'carte (tap to pay)' => '카드 (Tap to Pay)', 'espèces' => '현금', 'autre' => '기타', 'autrement' => '다른 방법',
                            'en ligne' => '온라인', 'moyen non noté' => '결제 수단 미기록'];
/** Pourquoi une page de paiement est fermée, un paiement n'aboutit pas, ou un lien ne peut pas être créé (paiement.php). */
const KO_PAIEMENT_RAISONS = ['commande annulée' => '주문 취소', 'commande remise' => '전달 완료된 주문', 'commande sans suite' => '진행 안 된 주문',
                             'commande payée autrement' => '다른 방법으로 결제됨', 'prix changé' => '가격 변경', 'délai de paiement dépassé' => '결제 시간 초과',
                             'le client a choisi d\'envoyer sa demande sans payer' => '고객이 결제 없이 문의를 보내기로 함', 'commande supprimée' => '주문 삭제',
                             'nouveau lien pour un autre montant' => '다른 금액의 새 링크', 'erreur technique au moment du paiement' => '결제할 때 기술 오류',
                             'lien expiré chez Qonto' => 'Qonto에서 링크 만료', 'lien annulé' => '링크 취소됨', 'commande effacée' => '삭제된 주문',
                             'les professionnels paient sur facture' => '업체는 청구서로 결제해요', 'déjà payée' => '이미 결제됨', 'un paiement en ligne est déjà arrivé' => '온라인 결제가 이미 들어왔어요',
                             'la commande n\'est pas confirmée' => '주문이 확정되지 않았어요', 'commande déjà retirée' => '이미 픽업한 주문', 'pas encore de prix final' => '아직 최종 가격이 없어요',
                             'le client est en train de payer avec le lien déjà envoyé : attendez quelques minutes' => '고객이 이미 보낸 링크로 결제하는 중이에요. 몇 분 기다리세요',
                             'page de paiement expirée chez Stripe' => 'Stripe에서 결제 페이지 만료', 'remplacée par une nouvelle page de paiement' => '새 결제 페이지로 바뀜', 'la commande a changé pendant l\'ouverture' => '결제 페이지를 여는 동안 주문이 바뀜', 'le bouton « Payer en ligne » est éteint dans les Paramètres' => '설정에서 « Payer en ligne » 버튼이 꺼져 있어요', 'le paiement en ligne depuis la commande est suspendu' => '주문에서 하는 온라인 결제는 잠시 멈췄어요'];
/** Les erreurs de Stripe et les refus de clé (paiement.php : stripe_erreur, stripe_cle_refus, stripe_secret_refus), en clair. */
const KO_STRIPE_ERREURS = ['clé refusée par Stripe (supprimée, expirée ou mal copiée)' => 'Stripe가 키를 거부했어요 (삭제됐거나, 만료됐거나, 잘못 복사됐어요)',
                           'la clé n\'a pas le droit « Checkout Sessions : écriture » chez Stripe' => '이 키에는 Stripe의 « Checkout Sessions: 쓰기 » 권한이 없어요',
                           'inconnu chez Stripe (autre compte, ou mode test)' => 'Stripe에 없어요 (다른 계정이거나 테스트 모드예요)',
                           'trop de demandes à Stripe, réessayez dans une minute' => 'Stripe에 요청이 너무 많아요. 1분 뒤에 다시 해 보세요',
                           'Stripe a un souci de son côté, réessayez plus tard' => 'Stripe 쪽에 문제가 있어요. 나중에 다시 해 보세요',
                           'impossible de joindre Stripe' => 'Stripe에 연결할 수 없어요', 'clé de Stripe absente' => 'Stripe 키가 없어요', 'cURL manque sur ce serveur' => '이 서버에 cURL이 없어요',
                           'réponse inattendue de Stripe (session)' => 'Stripe의 예상하지 못한 응답 (세션)', 'réponse inattendue de Stripe (état de la session)' => 'Stripe의 예상하지 못한 응답 (세션 상태)',
                           'identifiant de session illisible' => '세션 번호를 읽을 수 없어요',
                           'c\'est une clé secrète, qui peut tout faire dans Stripe : créez une clé limitée (elle commence par rk_live_), avec le seul droit « Checkout Sessions : écriture »'
                               => 'Stripe에서 모든 것을 할 수 있는 비밀 키예요. « Checkout Sessions: 쓰기 » 권한만 있는 제한 키(rk_live_로 시작)를 만드세요',
                           'c\'est la clé publiable : il faut une clé limitée (elle commence par rk_live_)' => '공개 키예요. 제한 키(rk_live_로 시작)가 필요해요',
                           'ce n\'est pas une clé limitée de Stripe (elle commence par rk_live_, sans espace)' => 'Stripe 제한 키가 아니에요 (rk_live_로 시작하고 띄어쓰기가 없어요)',
                           'en essai, seulement une clé de test (rk_test_)' => '테스트에서는 테스트 키(rk_test_)만 써요',
                           'c\'est une clé du mode test : il faut celle du mode réel (rk_live_)' => '테스트 모드 키예요. 실제 모드 키(rk_live_)가 필요해요',
                           'collez la clé secrète de signature telle que Stripe l\'affiche : elle commence par whsec_, sans espace' => 'Stripe에 보이는 그대로 서명 비밀 키를 붙여 넣으세요. whsec_로 시작하고 띄어쓰기가 없어요'];
function coreen_stripe_erreur(string $s): ?string {
    if (isset(KO_STRIPE_ERREURS[$s])) return KO_STRIPE_ERREURS[$s];
    if (preg_match('/^réponse inattendue de Stripe \(code (\d+)((?:, [A-Za-z0-9_\[\]]+)*)\)$/u', $s, $m)) return 'Stripe의 예상하지 못한 응답 (코드 ' . $m[1] . $m[2] . ')';
    return null;
}
/** « 40 € par carte bancaire, le 28/11/2026 à 01 h 50 » → « 40 € (카드), 2026. 11. 28. 01:50 » ; null si un morceau est inconnu. */
function coreen_paiement_detail(string $s): ?string {
    if (!preg_match('/^([−-]?\d[\d ]*(?:,\d{1,2})? €)(?: par (.+?))?, le (.+)$/u', $s, $m) || ($d = coreen_date($m[3])) === null) return null;
    return $m[1] . (($m[2] ?? '') !== '' ? ' (' . (KO_PAIEMENT_MOYENS[$m[2]] ?? $m[2]) . ')' : '') . ', ' . $d;
}
function coreen_paiement_raison(string $s): ?string {
    if (isset(KO_PAIEMENT_RAISONS[$s])) return KO_PAIEMENT_RAISONS[$s];
    if (preg_match('/^annulé par (.+)$/u', $s, $m)) return $m[1] . ' 취소';
    if (preg_match('/^fermée par (.+)$/u', $s, $m)) return $m[1] . ' 닫음';
    if (preg_match('/^lien du mail changé par (.+)$/u', $s, $m)) return $m[1] . ': 이메일 링크 바꿈';
    if (preg_match('/^montant sous le minimum du paiement en ligne \((.+)\)$/u', $s, $m)) return '온라인 결제 최소 금액(' . $m[1] . ')보다 적어요';
    return null;
}

function coreen_date(string $s): ?string {
    $s = trim($s);
    if (preg_match('~^(\d{2})/(\d{2})/(\d{4})(?: à (\d{2}) h (\d{2}))?$~', $s, $m)) {
        return $m[3] . '. ' . (int)$m[2] . '. ' . (int)$m[1] . '.' . (isset($m[4]) ? ' ' . $m[4] . ':' . $m[5] : '');
    }
    if (preg_match('/^(?:(\p{L}+\.?) )?(\d{1,2}) (\p{L}+\.?)(?: (\d{4}))?$/u', $s, $m)) {
        $mo = KO_MOIS[mb_strtolower($m[3])] ?? null;
        if (!$mo) return null;
        $jour = '';
        if ($m[1] !== '') {
            $j = mb_strtolower($m[1]);
            if (isset(KO_JOURS[$j])) $jour = ' ' . KO_JOURS[$j];
            elseif (isset(KO_JOURS_COURTS[$j])) $jour = ' (' . KO_JOURS_COURTS[$j] . ')';
            else return null;
        }
        return (($m[4] ?? '') !== '' ? $m[4] . '년 ' : '') . $mo . '월 ' . (int)$m[2] . '일' . $jour;
    }
    return null;
}
/** Un ou plusieurs encaissements Qonto (« Tap to Pay du 11/11/2026 (20 €) + virement du 12/11/2026 (80 €, VIR …) ») → coréen ; le libellé
 *  de la banque reste tel quel ; null si un morceau est inconnu. */
function coreen_encaissements(string $s): ?string {
    $l = [];
    foreach (explode(' + ', $s) as $x) {
        if (!preg_match('~^(Tap to Pay|[Rr]emise de chèques|[Vv]irement|[Vv]ersement des paiements en ligne \((?:Stripe|Mollie)\)) du (\d{2}/\d{2}/\d{4}) \((.+)\)$~u', trim($x), $m) || ($d = coreen_date($m[2])) === null) return null;
        $l[] = match (mb_strtolower($m[1])) { 'tap to pay' => $d . ' Tap to Pay 입금', 'remise de chèques' => $d . ' 수표 입금',
                                              'versement des paiements en ligne (stripe)' => $d . ' 온라인 결제 입금 (Stripe)',
                                              'versement des paiements en ligne (mollie)' => $d . ' 온라인 결제 입금 (Mollie)', default => $d . ' 이체' } . ' (' . $m[3] . ')';
    }
    return implode(' + ', $l);
}
/** Un morceau du message « Lecture Qonto : … » (Paramètres › Qonto) → coréen ; null s'il est inconnu. */
function coreen_lecture_qonto(string $s): ?string {
    if (preg_match('/^(.+) : (\d+) facture\(s\) impayée\(s\), (.+)$/u', $s, $m)) return $m[1] . ': 미결제 청구서 ' . $m[2] . '건, ' . $m[3];
    if (preg_match('/^(\d+) encaissement\(s\) sur (\d+) jours$/u', $s, $m)) return $m[2] . '일 동안 입금 ' . $m[1] . '건';
    if (preg_match('/^(\d+) paiement\(s\) retrouvé\(s\) tout seul\(s\), (\d+) à vérifier$/u', $s, $m)) return '알아서 찾은 결제 ' . $m[1] . '건, 확인 필요 ' . $m[2] . '건';
    if (preg_match('/^(.+) \((.+)\) : (.+)$/u', $s, $m) && ($e = coreen_texte($m[3])) !== null) return $m[1] . ' (' . $m[2] . '): ' . $e;
    return null;
}
/** « il y a 3 h », « il y a 12 j », « le 02/09/2026 » → « 3시간 전 », « 12일 전 », « 2026. 9. 2. ». */
function coreen_relatif(string $s): ?string {
    if (preg_match('/^il y a (\d+) (min|h|j)$/', trim($s), $m)) return $m[1] . ['min' => '분', 'h' => '시간', 'j' => '일'][$m[2]] . ' 전';
    if (preg_match('/^le (.+)$/u', trim($s), $m)) return coreen_date($m[1]);
    return coreen_date($s);
}
/** « heure du retrait : 09 h 00 → 10 h 00 ; gâteaux » (bandeau après « Modifier la commande ») → coréen ; null si un morceau est inconnu. */
function coreen_modifs(string $s): ?string {
    $noms = ['jour du retrait' => '픽업 날짜', 'heure du retrait' => '픽업 시간', 'moment' => '시간대', 'plage' => '픽업 시간대', 'mode' => '방식', 'prix final' => '최종 가격', 'acompte' => '선금',
             'total des gâteaux' => '케이크 합계', 'gâteaux' => '케이크', 'gâteau personnalisé' => '맞춤 케이크', 'demande du professionnel' => '업체 요청', 'canal' => '경로', 'type' => '종류', 'facture' => '청구서', 'moyen de paiement' => '결제 수단',
             'vous a connue par' => '알게 된 경로'];
    $val = function (string $v): ?string {
        if ($v === 'aucun' || $v === 'aucune') return '없음';
        if (isset(KO_CONNU[$v])) return KO_CONNU[$v];
        if (preg_match('/^(\d{1,2}) h (\d{2})$/', $v, $m)) return $m[1] . ':' . $m[2];
        if (preg_match('/^[\d  .,]+ €$/u', $v)) return $v;
        if (isset(KO_MOMENTS[$v])) return KO_MOMENTS[$v];
        if (str_contains($v, '–')) return coreen_plage_courte($v);
        if ($v === 'Retrait à Meudon') return 'Meudon에서 픽업';
        if ($v === 'Livraison') return '배달';
        return coreen_date($v);
    };
    $out = [];
    foreach (explode(' ; ', $s) as $p) {
        if (preg_match('/^(.+?) : (.+) → (.+)$/u', $p, $m)) {
            $n = $noms[$m[1]] ?? null; $a = $val($m[2]); $b = $val($m[3]);
            if ($n === null || $a === null || $b === null) return null;
            $out[] = $n . ': ' . $a . ' → ' . $b;
        } elseif (isset($noms[$p])) $out[] = $noms[$p];
        else return null;
    }
    return implode(' ; ', $out);
}
/** Le moment d'un retrait : « sam. 7 nov., 09 h 30 », « mardi 10 novembre, après-midi (livraison) ». */
function coreen_retrait(string $s): ?string {
    if (!preg_match('/^(.+?)(?:, (matin|midi|après-midi|soir|\d{2} h \d{2}|\d{1,2} h(?: \d{2})? – \d{1,2} h(?: \d{2})?))?( \(livraison\))?$/u', trim($s), $m)) return null;
    $d = coreen_date($m[1]);
    if ($d === null) return null;
    $q = $m[2] ?? '';
    if ($q !== '') $q = ' ' . (KO_MOMENTS[$q] ?? (str_contains($q, '–') ? coreen_plage_courte($q) : preg_replace('/^(\d{2}) h (\d{2})$/', '$1:$2', $q)));
    return $d . $q . (!empty($m[3]) ? ' (배달)' : '');
}
/** « 10 h 30 – 12 h » → « 10:30–12:00 » (plage de retrait, spécification 007). */
function coreen_plage_courte(string $x): string {
    return preg_match('/^(\d{1,2}) h(?: (\d{2}))? – (\d{1,2}) h(?: (\d{2}))?$/u', $x, $a) ? sprintf('%d:%02d–%d:%02d', (int)$a[1], (int)($a[2] ?? 0), (int)$a[3], (int)($a[4] ?? 0)) : $x;
}
function coreen_mois(string $mois): ?string { $n = KO_MOIS[mb_strtolower($mois)] ?? null; return $n ? $n . '월' : null; }
/** Une liste d'allergènes écrite en français (« Soja, Lait ») → les noms coréens, avec le mot français entre parenthèses. */
function coreen_allergenes(string $s): ?string {
    $inverse = [];
    foreach (ALLERGENES as $code => $fr) $inverse[$fr] = $code;
    $out = [];
    foreach (explode(', ', $s) as $x) {
        if (!isset($inverse[$x])) return null;
        $out[] = ALLERGENES_KO[$inverse[$x]] ?? $x;
    }
    return implode(', ', $out);
}
/** Les noms de champs de l'historique (« nom, ville » → « 성, 도시 »). */
function coreen_champs(string $s): string {
    return implode(', ', array_map(fn($c) => KO_CHAMPS[trim($c)] ?? trim($c), explode(',', $s)));
}

/** Le titre coréen d'une modification préparée par l'assistant (PROPOSITIONS_TITRES, avec ou sans majuscule), ou null. */
function coreen_titre_proposition(string $fr): ?string {
    if (!defined(__NAMESPACE__ . '\\PROPOSITIONS_TITRES')) return null;
    foreach (PROPOSITIONS_TITRES as [$f, $k]) if (mb_strtolower($f) === mb_strtolower($fr)) return $k;
    return null;
}
/** Pourquoi une modification préparée ne peut pas se faire maintenant (proposition_formulaire). */
const KO_PROPOSITION_RAISONS = ['action inconnue' => '알 수 없는 작업이에요', 'la fiche n\'existe plus ou a changé' => '대상이 없어졌거나 바뀌었어요',
                                'c\'est déjà fait' => '이미 했어요', 'le client n\'existe plus' => '고객 정보가 더 이상 없어요', 'c\'est déjà le cas' => '이미 그렇게 되어 있어요'];

/* ---------- Phrases qui contiennent un nombre, une date ou un nom ---------- */
/** Le résumé d'une reprise (reprise_resume), morceau par morceau ; null si un morceau est inconnu. */
const KO_REPRISE_RAISONS = ['le fichier n\'a pas pu être lu (2 Mo au plus)' => '파일을 읽을 수 없었어요 (최대 2 MB)',
                            'ce fichier n\'est pas un JSON lisible' => '읽을 수 있는 JSON 파일이 아니에요', 'erreur pendant l\'enregistrement' => '저장 중 오류가 났어요'];
function coreen_reprise(string $s): ?string {
    $motifs = ['/^(\d+) client\(s\) créé\(s\)$/u' => '고객 %s명 생성', '/^(\d+) déjà connu\(s\)$/u' => '%s명은 이미 있음', '/^(\d+) commande\(s\) créée\(s\)$/u' => '주문 %s건 생성',
               '/^(\d+) déjà présente\(s\)$/u' => '%s건은 이미 있음', '/^(\d+) produit\(s\) pro ajouté\(s\)$/u' => '업체용 제품 %s개 추가', '/^(\d+) prix pro mis à jour$/u' => '업체용 가격 %s개 수정',
               '/^(\d+) ligne\(s\) rattachée\(s\) à la gamme pro$/u' => '업체용 제품에 연결된 줄 %s개'];
    $r = [];
    foreach (explode(', ', $s) as $x) {
        $y = null;
        foreach ($motifs as $re => $ko) if (preg_match($re, $x, $m)) { $y = sprintf($ko, $m[1]); break; }
        if ($y === null) return null;
        $r[] = $y;
    }
    return implode(', ', $r);
}
function coreen_motifs(): array {
    static $p = null;
    if ($p !== null) return $p;
    $t = fn(string $x): string => coreen_texte($x) ?? $x;
    $date = fn(string $x): ?string => coreen_date($x);
    $E = '[−-]?\d[\d ]*(?:,\d{1,2})? €';
    $N = '\d[\d ]*';
    $ML = 'janvier|février|mars|avril|mai|juin|juillet|août|septembre|octobre|novembre|décembre';
    // « 14 h – 18 h », « 9 h 30 – 12 h » → « 14:00–18:00 », « 9:30–12:00 »
    $plage = fn(string $x): ?string => preg_match('/^(\d{1,2}) h(?: (\d{2}))? – (\d{1,2}) h(?: (\d{2}))?$/u', $x, $a)
        ? sprintf('%d:%02d–%d:%02d', (int)$a[1], (int)($a[2] ?? 0), (int)$a[3], (int)($a[4] ?? 0)) : null;
    // « 5 jours », « 3 semaines », « 8 mois », « 1 an et 8 mois », « à venir »
    $duree = function (string $x): ?string {
        if ($x === 'à venir') return '예정';
        if ($x === 'depuis aujourd\'hui') return '오늘부터';
        if (preg_match('/^(\d+) jours?$/', $x, $a)) return $a[1] . '일';
        if (preg_match('/^(\d+) semaines$/', $x, $a)) return $a[1] . '주';
        if (preg_match('/^(\d+) mois$/', $x, $a)) return $a[1] . '개월';
        if (preg_match('/^(\d+) ans?(?: et (\d+) mois)?$/', $x, $a)) return $a[1] . '년' . (isset($a[2]) ? ' ' . $a[2] . '개월' : '');
        return null;
    };
    // Une indispo écrite en toutes lettres : « Samedi 14 novembre, toute la journée (Vacances) », « Du … au …, 14 h – 18 h »
    $indispo = function (string $x) use ($date, $plage): ?string {
        if (!preg_match('/^(.+?), (toute la journée|\d{1,2} h(?: \d{2})? – \d{1,2} h(?: \d{2})?)(?: \((.*)\))?$/us', $x, $a)) return null;
        $j = preg_match('/^Du (.+) au (.+)$/u', $a[1], $b) ? (($d1 = $date($b[1])) && ($d2 = $date($b[2])) ? $d1 . ' ~ ' . $d2 : null) : $date($a[1]);
        if ($j === null) return null;
        return $j . ', ' . ($a[2] === 'toute la journée' ? '하루 종일' : $plage($a[2])) . (($a[3] ?? '') !== '' ? ' (' . $a[3] . ')' : '');
    };
    $p = [
        // L'assistant : modifications préparées et confirmées (07/11/2026)
        ['/^Préparée par l\'assistant et confirmée : ([^()]+?)(?: \(([^()]*)\))?$/u', fn($m) => ($x = coreen_titre_proposition($m[1])) !== null
            ? '어시스턴트가 준비하고 확인함: ' . $x . (($m[2] ?? '') !== '' ? ' (' . $m[2] . ')' : '') : null],
        ['/^C\'est fait : (.+)\.$/u', fn($m) => ($x = coreen_titre_proposition($m[1])) !== null ? '완료: ' . $x . '.' : null],
        ['/^Impossible maintenant : (.+)\. Redemandez à l\'assistant\.$/u', fn($m) => isset(KO_PROPOSITION_RAISONS[$m[1]])
            ? '지금은 할 수 없어요: ' . KO_PROPOSITION_RAISONS[$m[1]] . '. 어시스턴트에게 다시 부탁하세요.' : null],
        // Une indispo seule, écrite en toutes lettres (carte de l'assistant)
        ['/^.+, (?:toute la journée|\d{1,2} h(?: \d{2})? – \d{1,2} h(?: \d{2})?)(?: \(.*\))?$/us', fn($m) => $indispo($m[0])],
        // Paiement en ligne (spécification 006, 28/11/2026 ; par Stripe, spécification 012, 07/12/2026)
        ['/^Page de paiement en ligne fermée \((.+)\)$/u', fn($m) => ($r = coreen_paiement_raison($m[1])) !== null ? '온라인 결제 페이지 닫음 (' . $r . ')' : null],
        ['/^Page de paiement en ligne à fermer \((.+)\) : Stripe n\'a pas répondu, réessayez depuis la commande$/u',
            fn($m) => ($r = coreen_paiement_raison($m[1])) !== null ? '닫아야 할 온라인 결제 페이지 (' . $r . '): Stripe가 응답하지 않았어요. 주문에서 다시 해 보세요' : null],
        ['/^Paiement en ligne non abouti \((.+)\) : demande à traiter comme les autres$/u',
            fn($m) => ($r = coreen_paiement_raison($m[1])) !== null ? '온라인 결제 안 됨 (' . $r . '): 다른 문의처럼 처리하세요' : null],
        ['/^Paiement en ligne reçu : (.+)$/u', fn($m) => ($x = coreen_paiement_detail($m[1])) !== null ? '온라인 결제 받음: ' . $x : null],
        ['/^Payé en ligne : (.+)$/u', fn($m) => ($x = coreen_paiement_detail($m[1])) !== null ? '온라인 결제 완료: ' . $x : null],
        ['/^Paiement en ligne remboursé dans (Stripe|Mollie) : (' . $E . ')$/u', fn($m) => $m[1] . '에서 온라인 결제 환불: ' . $m[2]],
        ['/^Le client a accepté les conditions de commande et paie en ligne sur le site \((' . $E . ')\) : place retenue jusqu\'à (\d{2}:\d{2})$/u',
            fn($m) => '고객이 주문 조건에 동의하고 사이트에서 온라인 결제 중 (' . $m[1] . '): ' . $m[2] . '까지 자리를 잡아 둠'],
        ['/^Paiement en ligne à vérifier : (' . $E . ') reçus avec une page de paiement créée avant un changement de prix ; la commande vaut maintenant (' . $E . ')\.$/u',
            fn($m) => '온라인 결제 확인 필요: 가격이 바뀌기 전에 연 결제 페이지로 ' . $m[1] . '을 받았어요. 지금 주문 금액은 ' . $m[2] . '이에요.'],
        ['/^Elle est partie sans le bouton « Payer en ligne » : (.+)\.$/u',
            fn($m) => ($r = coreen_paiement_raison($m[1])) !== null ? '« Payer en ligne » 버튼 없이 보냈어요: ' . $r . '.' : null],
        ['/^Pas de nouveau lien : (.+)\.$/u', fn($m) => ($r = coreen_paiement_raison($m[1])) !== null ? '새 링크를 만들지 않았어요: ' . $r . '.' : null],
        ['/^Le client est en train de payer en ligne sur le site \(place retenue jusqu\'à (\d{2}:\d{2})\) : attendez avant de lui répondre\.$/u',
            fn($m) => '고객이 지금 사이트에서 온라인 결제 중이에요 (' . $m[1] . '까지 자리를 잡아 둠). 답하기 전에 기다리세요.'],
        ['/^Reçu du paiement en ligne (envoyé automatiquement|renvoyé) à (\S+) : « (.+) »$/u',
            fn($m) => $m[2] . '에게 온라인 결제 영수증 ' . ($m[1] === 'renvoyé' ? '다시 보냄' : '자동 발송') . ': « ' . $m[3] . ' »'],
        ['/^Payée deux fois : en ligne \((.+)\) et (.+) : (' . $E . ') à rembourser au client dans Stripe\.$/u',
            fn($m) => ($x = coreen_paiement_detail($m[1])) !== null ? '두 번 결제됨: 온라인 (' . $x . '), ' . (KO_PAIEMENT_MOYENS[$m[2]] ?? $m[2]) . '. Stripe에서 고객에게 ' . $m[3] . '을 환불하세요.' : null],
        ['/^Payée en ligne après son annulation \((.+)\) : à rembourser en entier dans Stripe\.$/u',
            fn($m) => ($x = coreen_paiement_detail($m[1])) !== null ? '취소 뒤에 온라인으로 결제됨 (' . $x . '). Stripe에서 전액 환불하세요.' : null],
        ['/^Paiement en ligne à vérifier : Stripe annonce (un montant illisible|' . $E . ') au lieu de (' . $E . ')\.$/u',
            fn($m) => '온라인 결제 확인 필요: Stripe가 ' . $m[2] . ' 대신 ' . ($m[1] === 'un montant illisible' ? '읽을 수 없는 금액' : $m[1]) . '을 알려 왔어요.'],
        // Le nombre de bûches du jour (spécification 012, FR-013) : cadre Retrait de la commande, problème signalé
        ['/^Bûches du (.+) : (\d+) avec cette commande, pour (\d+) au plus par jour\.$/u',
            fn($m) => ($d = coreen_date($m[1])) !== null ? $d . ' 뷔슈: 이 주문까지 ' . $m[2] . '개, 하루 최대 ' . $m[3] . '개예요.' : null],
        ['/^Paiement en ligne : bûches au plus par jour : (\d+|pas de nombre)$/u',
            fn($m) => '온라인 결제: 하루 최대 뷔슈 수: ' . ($m[1] === 'pas de nombre' ? '숫자 없음' : $m[1] . '개')],
        ['/^Paiement en ligne : bouton de la confirmation (allumé|éteint), « Commander et payer » (allumé|éteint)$/u',
            fn($m) => '온라인 결제: 확정 이메일 버튼 ' . ($m[1] === 'allumé' ? '켬' : '끔') . ', « Commander et payer » ' . ($m[2] === 'allumé' ? '켬' : '끔')],
        ['/^Frais estimés : (' . $E . ') \(barème des Paramètres ; les frais réels sont retenus sur les versements de Stripe\)$/u',
            fn($m) => '예상 수수료: ' . $m[1] . ' (설정의 요율 기준. 실제 수수료는 Stripe 입금에서 빠져요)'],
        ['/^Remboursé dans Stripe, noté le (.+) par (.+)$/u', fn($m) => ($d = coreen_date($m[1])) ? 'Stripe에서 환불함 · ' . $d . ' 기록 (' . $m[2] . ')' : null],
        ['/^Reçu envoyé le (.+)\.$/u', fn($m) => ($d = coreen_date($m[1])) ? $d . ' 영수증 보냄.' : null],
        ['/^Payé le (.+)$/u', fn($m) => ($d = coreen_date($m[1])) ? $d . ' 결제됨' : null],
        ['/^lien créé le (.+)$/u', fn($m) => ($d = coreen_date($m[1])) ? $d . ' 링크 만듦' : null],
        ['/^commandé sur le site le (.+)$/u', fn($m) => ($d = coreen_date($m[1])) ? $d . ' 사이트에서 주문' : null],
        ['/^ouvert depuis le mail le (.+)$/u', fn($m) => ($d = coreen_date($m[1])) ? $d . ' 이메일에서 열림' : null],
        ['/^Lien « Payer en ligne » du client \((' . $E . ')\), à copier pour un SMS ou WhatsApp :$/u', fn($m) => '고객의 « Payer en ligne » 링크 (' . $m[1] . '). 문자나 WhatsApp으로 보낼 때 복사하세요:'],
        ['/^Le client ouvre une page de paiement en ligne depuis le mail de confirmation \((' . $E . ')\)$/u', fn($m) => '고객이 확정 이메일에서 온라인 결제 페이지를 열었어요 (' . $m[1] . ')'],
        ['/^Envoyer le reçu à (\S+) \?$/u', fn($m) => $m[1] . '로 영수증을 보낼까요?'],
        ['/^À rembourser : (' . $E . ')$/u', fn($m) => '환불할 금액: ' . $m[1]],
        ['/^Le remboursement de (' . $E . ') est bien fait dans Stripe \?$/u', fn($m) => 'Stripe에서 ' . $m[1] . ' 환불을 마쳤나요?'],
        ['/^Le bouton « Payer en ligne » \((' . $E . ')\) part avec la confirmation\. Pour un client sans email, créez le lien et copiez-le\.$/u',
            fn($m) => '« Payer en ligne » 버튼(' . $m[1] . ')이 확정 이메일과 함께 나가요. 이메일이 없는 고객은 링크를 만들어 복사하세요.'],
        ['/^Pas de paiement en ligne pour cette commande : (.+)\.$/u', fn($m) => ($r = coreen_paiement_raison($m[1])) !== null ? '이 주문은 온라인 결제를 할 수 없어요: ' . $r . '.' : null],
        ['/^Pas de lien pour cette commande(?: : (.+))?\.$/u',
            fn($m) => ($r = ($m[1] ?? '') === '' ? '' : coreen_paiement_raison($m[1])) !== null ? '이 주문은 결제 링크를 만들 수 없어요' . ($r !== '' ? ': ' . $r : '') . '.' : null],
        ['/^Avec le bouton « Payer en ligne » \((' . $E . ')\)$/u', fn($m) => '« Payer en ligne » 버튼 포함 (' . $m[1] . ')'],
        ['/^Elle a été payée en ligne : remboursez (' . $E . ') en entier dans Stripe \(cadre « Paiement en ligne »\)\.$/u',
            fn($m) => '온라인으로 결제된 주문이에요. Stripe에서 ' . $m[1] . ' 전액을 환불하세요 (‘온라인 결제’ 칸).'],
        ['/^Stripe n\'a pas répondu \((.+)\) : rien n\'a changé, réessayez dans un moment\.$/u',
            fn($m) => 'Stripe가 응답하지 않았어요 (' . (coreen_stripe_erreur($m[1]) ?? $m[1]) . '). 바뀐 것은 없어요. 잠시 뒤에 다시 해 보세요.'],
        ['/^Clé non enregistrée : (.+)\.$/u', fn($m) => ($r = coreen_stripe_erreur($m[1])) !== null ? '키를 저장하지 않았어요: ' . $r . '.' : null],
        ['/^Clé secrète non enregistrée : (.+)\.$/u', fn($m) => ($r = coreen_stripe_erreur($m[1])) !== null ? '서명 비밀 키를 저장하지 않았어요: ' . $r . '.' : null],
        ['/^Dernière erreur de Stripe, le (.+?) : (.+)\.$/u',
            fn($m) => ($d = coreen_date($m[1])) !== null && ($r = coreen_stripe_erreur($m[2])) !== null ? $d . ' Stripe 마지막 오류: ' . $r . '.' : null],
        ['/^Réservée sur le site, paiement en ligne en cours(.*)$/u',
            fn($m) => ($x = coreen_motif('Demande envoyée par le formulaire du site' . $m[1])) !== null && str_starts_with($x, '사이트 문의 양식으로 접수')
                ? '사이트에서 예약, 온라인 결제 중' . substr($x, strlen('사이트 문의 양식으로 접수')) : null],
        // Historique de la spécification 006 (liens de Qonto, jamais allumés) : événements déjà écrits
        ['/^Commande de la carte passée sur le site, paiement en ligne en cours(.*)$/u',
            fn($m) => ($x = coreen_motif('Demande envoyée par le formulaire du site' . $m[1])) !== null && str_starts_with($x, '사이트 문의 양식으로 접수')
                ? '사이트에서 메뉴 케이크 주문, 온라인 결제 중' . substr($x, strlen('사이트 문의 양식으로 접수')) : null],
        ['/^Lien de paiement en ligne créé : (' . $E . ')$/u', fn($m) => '온라인 결제 링크 만듦: ' . $m[1]],
        ['/^Lien de paiement en ligne annulé \((.+)\)$/u', fn($m) => ($r = coreen_paiement_raison($m[1])) !== null ? '온라인 결제 링크 취소 (' . $r . ')' : null],
        // Qonto (Paramètres) : l'espace relié
        ['/^Relié le (.+?) par (.+?)(?: · dernière lecture (.+))?$/u', function ($m) {
            $d = coreen_date($m[1]);
            $d2 = ($m[3] ?? '') !== '' ? coreen_date($m[3]) : '';
            return $d !== null && $d2 !== null ? $d . ' 연결 (' . $m[2] . ')' . ($d2 !== '' ? ' · 마지막으로 읽은 때 ' . $d2 : '') : null;
        }],
        ['/^Retirer l\'espace Qonto « (.+) » \? La gestion ne le lira plus\.$/u', fn($m) => 'Qonto 공간 « ' . $m[1] . ' »을 뺄까요? 관리 화면이 더 이상 읽지 않아요.'],
        ['/^Dernière erreur : (.+)$/u', fn($m) => '마지막 오류: ' . $m[1]],
        ['/^Aucun encaissement Qonto non rapproché sur les (\d+) derniers jours\.$/u', fn($m) => '최근 ' . $m[1] . '일 동안 대조되지 않은 Qonto 입금이 없어요.'],
        // Plages de retrait (spécification 007, 27/11/2026)
        ['/^La plage (.+?) du (.+) est fermée aux nouvelles demandes : les clients ne peuvent plus la choisir sur le site\.$/u',
            fn($m) => ($d = coreen_date($m[2])) && ($h = $plage($m[1])) ? $d . ' ' . $h . ' 시간대를 새 주문에 닫았어요. 고객이 사이트에서 더 이상 고를 수 없어요.' : null],
        // Audit n° 10 (28/11/2026)
        ['/^Les (\d+) retraits déjà confirmés sont maintenus\.$/u', fn($m) => '이미 확정된 픽업 ' . $m[1] . '건은 그대로예요.'],
        ['/^Elle reste complète \((\d+) sur (\d+)\) : augmentez son maximum pour la proposer de nouveau sur le site\.$/u',
            fn($m) => '아직 꽉 차 있어요 (' . $m[1] . '명 / 최대 ' . $m[2] . '명). 사이트에 다시 나오게 하려면 최대 인원을 늘리세요.'],
        ['/^Ce retrait tombe sur une indispo : (.+)\.$/us', fn($m) => ($x = $indispo($m[1])) ? '이 픽업은 예약 불가와 겹쳐요: ' . $x . '.' : null],
        ['/^Le retrait a changé depuis la confirmation envoyée (.+) : prévenez le client en lui renvoyant la confirmation\.$/u',
            fn($m) => ($d = coreen_date($m[1])) ? '확정 이메일을 보낸 뒤 (' . $d . ') 픽업이 바뀌었어요. 확정 이메일을 다시 보내 고객에게 알려 주세요.' : null],
        ['/^Commande modifiée, en exception convenue avec le client\. Changé : (.+)\.$/us',
            fn($m) => ($x = coreen_modifs($m[1])) !== null ? '고객과 정한 예외로 주문을 수정했어요. 바뀐 내용: ' . $x . '.' : null],
        ['/^Retrait (confirmé|déplacé|saisi) en exception convenue avec le client : (.+)$/us',
            fn($m) => ($x = coreen_traduction($m[2])) !== null ? '고객과 정한 예외로 픽업을 ' . ['confirmé' => '확정했어요', 'déplacé' => '옮겼어요', 'saisi' => '입력했어요'][$m[1]] . ': ' . $x : null],
        ['/^(\d{1,2}) h (\d{2})$/', fn($m) => $m[1] . ':' . $m[2]],
        ['/^La plage (.+?) du (.+) est rouverte\.$/u', fn($m) => ($d = coreen_date($m[2])) && ($h = $plage($m[1])) ? $d . ' ' . $h . ' 시간대를 다시 열었어요.' : null],
        ['/^La plage (.+?) du (.+) accepte maintenant (\d+) retraits? au plus( \(le maximum par défaut\))?\.$/u',
            fn($m) => ($d = coreen_date($m[2])) && ($h = $plage($m[1])) ? $d . ' ' . $h . ' 시간대: 최대 ' . $m[3] . '명' . (!empty($m[4]) ? ' (기본값)' : '') . '이에요.' : null],
        ['/^Enregistré : (\d+) retraits? au plus par plage, sauf les plages que vous avez réglées dans l\'Agenda\.$/u',
            fn($m) => '저장했어요. 시간대마다 최대 ' . $m[1] . '명이에요. 일정에서 따로 정한 시간대는 그대로예요.'],
        ['/^Revenir à (\d+) \(par défaut\)$/u', fn($m) => '기본값 ' . $m[1] . '명으로 되돌리기'],
        ['/^(Fermer|Rouvrir) la plage (.+)$/u', fn($m) => ($h = $plage($m[2])) ? $h . ' 시간대 ' . ($m[1] === 'Fermer' ? '닫기' : '다시 열기') : null],
        ['/^(?:Attention : )?Cette plage est déjà complète : (\d+) sur (\d+) \((.+), (.+)\)\.$/u',
            fn($m) => ($d = coreen_date($m[3])) && ($h = $plage($m[4])) ? (str_starts_with($m[0], 'Attention') ? '주의: ' : '') . '이 시간대는 이미 꽉 찼어요: ' . $m[1] . '명 / 최대 ' . $m[2] . '명 (' . $d . ', ' . $h . ').' : null],
        ['/^(?:Attention : )?Cette plage est complète avec (?:le client|les (\d+) clients) en train de payer en ligne sur le site : (\d+) sur (\d+) \+ (\d+) en paiement \((.+), (.+)\)\.$/u',
            fn($m) => ($d = coreen_date($m[5])) && ($h = $plage($m[6])) ? (str_starts_with($m[0], 'Attention') ? '주의: ' : '') . '사이트에서 온라인 결제 중인 고객까지 합치면 이 시간대는 꽉 찼어요: ' . $m[2] . '명 / 최대 ' . $m[3] . '명 + 결제 중 ' . $m[4] . '명 (' . $d . ', ' . $h . ').' : null],
        ['/^(?:Attention : )?Vous avez fermé cette plage \((.+), (.+)\)\.$/u',
            fn($m) => ($d = coreen_date($m[1])) && ($h = $plage($m[2])) ? (str_starts_with($m[0], 'Attention') ? '주의: ' : '') . '닫아 둔 시간대예요 (' . $d . ', ' . $h . ').' : null],
        ['/^Attention : (Le dimanche, Madame Cho est fermée au public : à garder seulement pour un cas particulier convenu par téléphone\.|Ce jour est fermé au public \(pas de retrait le 24 décembre\)\.)$/u',
            fn($m) => ($x = coreen_dico()[$m[1]] ?? null) ? '주의: ' . $x : null],
        ['/^(.+) \(ancien moment\)$/u', fn($m) => ($x = coreen_dico()[$m[1]] ?? null) ? $x . ' (이전 시간대)' : null],
        ['/^Retraits confirmés sur le maximum de la plage \((\d+) par défaut, à changer dans Plus › Paramètres\)\.$/u',
            fn($m) => '확정된 픽업 수와 시간대의 최대 인원이에요 (기본 ' . $m[1] . '명, 더보기 › 설정에서 바꿔요).'],
        // Agenda, indispos et ventes par gâteau (07/11/2026)
        ['/^(\d{1,2}) h(?: (\d{2}))? – (\d{1,2}) h(?: (\d{2}))?$/u', fn($m) => $plage($m[0])],
        ['/^(\d+) commande\(s\) en cours$/', fn($m) => '진행 중인 주문 ' . $m[1] . '건'],
        ['/^(\d+) rappels? à envoyer$/u', fn($m) => '보낼 픽업 알림 ' . $m[1] . '건'],
        ['/^Le rappel est déjà parti ou noté \((.+)\) : rien n\'a été renvoyé\. Pour le renvoyer exprès, rouvrez la commande et touchez « Renvoyer »\.$/u',
            fn($m) => '픽업 알림을 이미 보냈거나 기록했어요 (' . $m[1] . '). 다시 보내지 않았어요. 일부러 다시 보내려면 주문을 다시 열고 ‘다시 보내기’를 누르세요.'],
        ['/^Indispo (ajoutée|modifiée)\. Attention : (\d+) commandes? en cours tombe(?:nt)? dessus, à voir avec le client\.$/u',
            fn($m) => '예약 불가를 ' . ($m[1] === 'ajoutée' ? '추가' : '수정') . '했어요. 주의: 진행 중인 주문 ' . $m[2] . '건이 겹쳐요. 고객과 상의하세요.'],
        ['/^Commande confirmée, mais le retrait tombe sur une indispo : (.+)\. Vérifiez avec le client, ou changez la date\.$/us',
            fn($m) => ($x = $indispo($m[1])) ? '주문을 확정했어요. 하지만 픽업이 예약 불가와 겹쳐요: ' . $x . '. 고객과 확인하거나 날짜를 바꾸세요.' : null],
        ['/^Indispo ce jour-là : (.+)\. Vérifiez avec le client, ou changez la date\.$/us',
            fn($m) => ($x = $indispo($m[1])) ? '이날은 예약 불가예요: ' . $x . '. 고객과 확인하거나 날짜를 바꾸세요.' : null],
        ['/^(\d+) (?:ans?|mois|semaines|jours?)(?: et \d+ mois)?$/u', fn($m) => $duree($m[0])],
        ['/^Proposé depuis (' . $ML . ') (\d{4}) \((.+)\)$/u', fn($m) => ($mo = coreen_mois($m[1])) && ($d = $duree($m[3])) ? '판매 시작: ' . $m[2] . '년 ' . $mo . ' (' . $d . ')' : null],
        ['/^(?:En 12 mois : )?(\d+) aux particuliers \(B2C\), (' . $E . ') (HT|TTC)$/u', fn($m) => (str_starts_with($m[0], 'En 12') ? '최근 12개월: ' : '') . '개인(B2C) ' . $m[1] . '개, ' . $m[2] . ($m[3] === 'HT' ? ' (부가세 별도)' : ' (부가세 포함)')],
        ['/^(?:En 12 mois : )?(\d+) aux pros \(B2B\), (' . $E . ') (HT|TTC)$/u', fn($m) => (str_starts_with($m[0], 'En 12') ? '최근 12개월: ' : '') . '업체(B2B) ' . $m[1] . '개, ' . $m[2] . ($m[3] === 'HT' ? ' (부가세 별도)' : ' (부가세 포함)')],
        // Chiffre d'affaires d'un mois (infobulle du graphique), demande d'Olivier du 07/11/2026
        ['/^(\p{Lu}\p{Ll}+) (\d{4}) : (' . $E . ') (HT|TTC) · particuliers (' . $E . ') \((\d+ %)\) · professionnels (' . $E . ') \((\d+ %)\)$/u',
            fn($m) => ($mo = coreen_mois($m[1])) ? $m[2] . '년 ' . $mo . ': ' . $m[3] . ($m[4] === 'HT' ? ' (부가세 별도)' : ' (부가세 포함)') . ' · 개인 ' . $m[5] . ' (' . $m[6] . ') · 업체 ' . $m[7] . ' (' . $m[8] . ')' : null],
        ['/^(\p{Lu}\p{Ll}+) (\d{4}) : aucune vente remise$/u', fn($m) => ($mo = coreen_mois($m[1])) ? $m[2] . '년 ' . $mo . ': 판매 없음' : null],
        // Mois et base des montants (tuile « Panier moyen » d'Aujourd'hui)
        ['/^(' . $ML . ') · (HT|TTC)$/u', fn($m) => ($mo = coreen_mois($m[1])) ? $mo . ' · ' . ($m[2] === 'HT' ? '부가세 별도' : '부가세 포함') : null],
        ['/^(\d+) clients? : (\d+) particuliers? \(B2C\), (\d+) professionnels? \(B2B\)$/', fn($m) => '고객 ' . $m[1] . '명: 개인(B2C) ' . $m[2] . '명, 업체(B2B) ' . $m[3] . '곳'],
        // Dates seules, moments de retrait, heures, durées
        ['~^\d{2}/\d{2}/\d{4}(?: à \d{2} h \d{2})?$~', fn($m) => coreen_date($m[0])],
        ['/^(?:\p{L}+\.? )?\d{1,2} \p{L}+\.?(?: \d{4})?(?:, (?:matin|midi|après-midi|soir|\d{2} h \d{2}))?(?: \(livraison\))?$/u', fn($m) => coreen_retrait($m[0])],
        ['/^il y a \d+ (?:min|h|j)$/', fn($m) => coreen_relatif($m[0])],
        ['/^(\d{2}) h (\d{2})$/', fn($m) => $m[1] . ':' . $m[2]],
        ['/^(\d+) h$/', fn($m) => $m[1] . '시간'],
        ['/^(\d+) min(?: (\d+) s)?$/', fn($m) => $m[1] . '분' . (isset($m[2]) ? ' ' . $m[2] . '초' : '')],
        ['/^(\d+) s$/', fn($m) => $m[1] . '초'],
        ['/^(\p{Lu}\p{Ll}+) (\d{4})$/u', fn($m) => ($mo = coreen_mois($m[1])) ? $m[2] . '년 ' . $mo : null],
        ['/^(\p{Lu}\p{Ll}+) (\d{4}) : (' . $E . '), (\d+) commande\(s\)$/u', fn($m) => ($mo = coreen_mois($m[1])) ? $m[2] . '년 ' . $mo . ': ' . $m[3] . ', 주문 ' . $m[4] . '건' : null],
        ['~^(\d{1,2})/(\d{1,2})$~', fn($m) => $m[2] . '/' . $m[1]],
        ['/^Du (.+) au (.+)$/u', fn($m) => ($a = $date($m[1])) && ($b = $date($m[2])) ? $a . ' ~ ' . $b : null],
        // Montants et unités
        ['/^(' . $E . ') TTC$/u', fn($m) => $m[1] . ' (부가세 포함)'],
        ['/^(' . $E . ') la pièce$/u', fn($m) => $m[1] . ' / 개'],
        ['/^(' . $E . ') le kg$/u', fn($m) => $m[1] . ' / kg'],
        ['/^(' . $E . ') le litre$/u', fn($m) => $m[1] . ' / L'],
        ['/^dès (' . $E . ')$/u', fn($m) => $m[1] . '부터'],
        ['/^(\d+) tailles · dès (' . $E . ')$/u', fn($m) => '크기 ' . $m[1] . '가지 · ' . $m[2] . '부터'],
        ['/^(\d+) parfums · (' . $E . ') la pièce$/u', fn($m) => '맛 ' . $m[1] . '가지 · ' . $m[2] . ' / 개'],
        ['/^(\d+) tailles$/', fn($m) => '크기 ' . $m[1] . '가지'],
        ['/^(\d+) parfums$/', fn($m) => '맛 ' . $m[1] . '가지'],
        ['/^([\d,]+) pièces?$/', fn($m) => $m[1] . '개'],
        ['/^au moins (\d+) pièces$/', fn($m) => '최소 ' . $m[1] . '개'],
        ['/^([\d ]+) Ko$/', fn($m) => $m[1] . ' KB'],
        ['/^TVA ([\d,]+ %)$/u', fn($m) => '부가세 ' . $m[1]],
        ['/^([\d,]+ %) du prix HT$/u', fn($m) => '부가세 별도 가격의 ' . $m[1]],
        ['/^Coût matières et emballage \((' . $E . ')\)$/u', fn($m) => '재료비와 포장비 (' . $m[1] . ')'],
        ['/^pas encore fixé \(indicatif : (' . $E . ')\)$/u', fn($m) => '아직 정하지 않음 (참고: ' . $m[1] . ')'],
        ['/^acompte (' . $E . ')$/u', fn($m) => '선금 ' . $m[1]],
        ['/^facture (.+)$/u', fn($m) => '청구서 ' . $m[1]],
        ['/^Acompte de (' . $E . ') reçu$/u', fn($m) => '선금 ' . $m[1] . ' 받음'],
        ['/^à encaisser : (' . $E . ')$/u', fn($m) => '받을 금액: ' . $m[1]],
        // Compteurs
        ['/^(\d+) commandes?$/', fn($m) => '주문 ' . $m[1] . '건'],
        ['/^(\d+) commande(?:\(s\)|s)? remise(?:\(s\)|s)?$/', fn($m) => '전달 완료 주문 ' . $m[1] . '건'],
        ['/^(\d+) livraison(?:\(s\)|s)? remise(?:\(s\)|s)?$/', fn($m) => '배달 완료 ' . $m[1] . '건'],
        ['/^(\d+) aujourd\'hui$/', fn($m) => '오늘 ' . $m[1]],
        ['/^(\d+) en cours$/', fn($m) => '진행 중 ' . $m[1] . '건'],
        ['/^(\d+) en retard$/', fn($m) => $m[1] . '건 늦음'],
        ['/^(\d+) autre\(s\) demande\(s\)$/', fn($m) => '다른 문의 ' . $m[1] . '건'],
        ['/^(\d+) demande\(s\) en tout$/', fn($m) => '전체 문의 ' . $m[1] . '건'],
        ['/^(\d+) demandé\(s\)$/', fn($m) => $m[1] . '건 요청'],
        ['/^(\d+) professionnel\(s\)$/', fn($m) => '업체 ' . $m[1] . '곳'],
        ['/^(\d+) clients?(?:, dont (\d+) professionnels?)?$/', fn($m) => '고객 ' . $m[1] . '명' . (isset($m[2]) ? ', 그중 업체 ' . $m[2] . '곳' : '')],
        ['/^(\d+) demande\(s\) reçue\(s\) en (' . $ML . ')\.$/u', fn($m) => coreen_mois($m[2]) . '에 문의 ' . $m[1] . '건 접수.'],
        ['/^Remises en (' . $ML . ')$/u', fn($m) => coreen_mois($m[1]) . ' 전달 완료'],
        ['/^Remises en (' . $ML . ') (\d{4})$/u', fn($m) => $m[2] . '년 ' . coreen_mois($m[1]) . ' 전달 완료'],
        ['/^(\d+) vendu\(s\) en 12 mois$/', fn($m) => '12개월 동안 ' . $m[1] . '개 판매'],
        ['/^(\d+) vendu\(s\)$/', fn($m) => $m[1] . '개 판매'],
        ['/^(\d+) ingrédient\(s\), coût (' . $E . ')$/u', fn($m) => '재료 ' . $m[1] . '개, 원가 ' . $m[2]],
        ['/^(\d+) ingrédients?$/u', fn($m) => '재료 ' . $m[1] . '개'],
        ['/^(\d+) ingrédient\(s\) sans prix : le coût est sous-estimé\.$/u', fn($m) => '가격이 없는 재료 ' . $m[1] . '개: 원가가 실제보다 낮게 나와요.'],
        ['/^(\d+) jour\(s\) avant le retrait$/', fn($m) => '픽업 ' . $m[1] . '일 전까지'],
        ['/^(\d+) sur (\d+) en moins de 24 h$/', fn($m) => $m[2] . '건 중 ' . $m[1] . '건 24시간 안에 답장'],
        ['/^(' . $N . ') demande\(s\) envoyée\(s\)$/', fn($m) => '문의 ' . $m[1] . '건'],
        ['/^(' . $N . ') demande\(s\) envoyée\(s\) après un scan$/', fn($m) => '스캔 후 문의 ' . $m[1] . '건'],
        ['/^(' . $N . ') pages vues$/', fn($m) => '페이지뷰 ' . $m[1] . '회'],
        ['/^([\d, ]+ %) des visites, 30 jours$/u', fn($m) => '방문의 ' . $m[1] . ' (30일)'],
        ['/^(' . $N . ') visites?$/', fn($m) => '방문 ' . $m[1] . '회'],
        ['/^(.+) : (' . $N . ') visites?$/u', fn($m) => ($d = coreen_date($m[1])) ? $d . ': 방문 ' . $m[2] . '회' : null],
        ['/^Commandes et demandes \((\d+)\)$/', fn($m) => '주문과 문의 (' . $m[1] . ')'],
        ['/^(\d+) produits · version (.+)$/u', fn($m) => '제품 ' . $m[1] . '개 · 버전 ' . $m[2]],
        ['/^(\d+) enregistrée\(s\)(?:, dernière le (.+))?$/u', fn($m) => $m[1] . '건 저장' . (isset($m[2]) ? ', 최근 ' . ($date($m[2]) ?? $m[2]) : '')],
        ['/^(.+) : (\d+) demande\(s\), (\d+) client\(s\)$/u', fn($m) => ($d = $date($m[1])) ? $d . ': 문의 ' . $m[2] . '건, 고객 ' . $m[3] . '명' : null],
        ['/^(\d+) demande\(s\), (\d+) client\(s\), (\d+) ligne\(s\) de journal$/', fn($m) => '문의 ' . $m[1] . '건, 고객 ' . $m[2] . '명, 기록 ' . $m[3] . '줄'],
        // Repères dans les listes
        ['/^reçue (.+)$/u', fn($m) => ($d = coreen_relatif($m[1])) ? $d . ' 접수' : null],
        ['/^dernier échange (.+)$/u', fn($m) => ($d = coreen_relatif($m[1])) ? '최근 연락 ' . $d : null],
        ['/^Commande (MC-\d{6}-[0-9A-F]{4}) mise à la corbeille, avec ses échanges : 30 jours pour la restaurer \(Plus › Corbeille\)\.$/u', fn($m) => '주문 ' . $m[1] . '을(를) 연락 내용과 함께 휴지통에 넣었어요. 30일 안에 되살릴 수 있어요(더보기 › 휴지통).'],
        ['/^Fiche (CL-\d+) mise à la corbeille : 30 jours pour la restaurer \(Plus › Corbeille\)\.$/u', fn($m) => '고객 정보 ' . $m[1] . '을(를) 휴지통에 넣었어요. 30일 안에 되살릴 수 있어요(더보기 › 휴지통).'],
        ['/^(Commande MC-[0-9A-F-]+|Fiche client CL-\d+) mise à la corbeille \((.*)\)$/u', fn($m) => $m[1] . ' 휴지통으로 (' . $m[2] . ')'],
        ['/^(Commande MC-[0-9A-F-]+|Fiche client CL-\d+) restaurée depuis la corbeille$/u', fn($m) => $m[1] . ' 휴지통에서 되살림'],
        ['/^Restaurer (MC-[0-9A-F-]+|CL-\d+) \?$/u', fn($m) => $m[1] . '을(를) 되살릴까요?'],
        ['/^Une commande (MC-[0-9A-F-]+) existe déjà\.$/u', fn($m) => '주문 ' . $m[1] . '이(가) 이미 있어요.'],
        ['/^Une fiche (CL-\d+) existe déjà\.$/u', fn($m) => '고객 정보 ' . $m[1] . '이(가) 이미 있어요.'],
        ['/^Supprimée le (.+)$/u', fn($m) => ($d = $date($m[1])) ? $d . ' 삭제' : null],
        ['/^Effacée dans (\d+) j$/u', fn($m) => $m[1] . '일 뒤 완전 삭제'],
        ['/^dernière le (.+)$/u', fn($m) => ($d = $date($m[1])) ? '최근 주문 ' . $d : null],
        ['/^client depuis le (.+)$/u', fn($m) => ($d = $date($m[1])) ? $d . '부터 고객' : null],
        ['/^vu (.+)$/u', fn($m) => ($d = coreen_relatif($m[1])) ? $d . ' 접속' : null],
        ['/^(Site|Email|Instagram|Téléphone|Marché|Sur place|Restaurant|Autre), le (.+)$/u', fn($m) => ($d = $date($m[2])) ? $t($m[1]) . ', ' . $d : null],
        ['/^Sans réponse depuis (\d+) (h|jours)$/', fn($m) => $m[1] . ($m[2] === 'h' ? '시간째' : '일째') . ' 답장 없음'],
        ['/^Rien depuis (\d+) j$/', fn($m) => $m[1] . '일째 소식 없음'],
        ['/^Recette : (\d+)\/(\d+)$/', fn($m) => '레시피: ' . $m[1] . '/' . $m[2]],
        ['/^marge (\d+) à (\d+) %$/', fn($m) => '마진 ' . ($m[1] === $m[2] ? $m[1] : $m[1] . '~' . $m[2]) . ' %'],
        ['/^Fiche validée le (.+)$/u', fn($m) => ($d = $date($m[1])) ? $d . ' 확인 완료' : null],
        ['/^Allergène absent du site : (.+)$/u', fn($m) => '사이트에 없는 알레르기 유발 성분: ' . (coreen_allergenes($m[1]) ?? $m[1])],
        ['/^Le site indique aussi (.+) : une mention de précaution à garder, ou un ingrédient pas encore saisi dans la recette\.$/u',
            fn($m) => '사이트에는 ' . (coreen_allergenes($m[1]) ?? $m[1]) . '도 적혀 있어요. 주의 문구로 남겨 두거나, 아직 레시피에 입력하지 않은 재료예요.'],
        ['/^(.+) \(hors carte\)$/u', fn($m) => $m[1] . ' (메뉴에 없음)'],
        ['/^(.+) \(variante retirée\)$/u', fn($m) => $m[1] . ' (없어진 옵션)'],
        ['/^(.+) \(contact effacé\)$/u', fn($m) => $m[1] . ' (연락처 삭제됨)'],
        ['/^Plaque : « (.*) »$/u', fn($m) => '초콜릿 플레이트: « ' . $m[1] . ' »'],
        ['/^plaque « (.*) »$/u', fn($m) => '플레이트 « ' . $m[1] . ' »'],
        ['/^(\d+ × .+) \(plaque « (.*) »\)$/u', fn($m) => $m[1] . ' (플레이트 « ' . $m[2] . ' »)'],
        ['/^Personnalisé : (.+)$/us', fn($m) => '맞춤: ' . $m[1]],
        ['/^Pro : (.+)$/us', fn($m) => '업체: ' . $m[1]],
        // Une commande
        ['/^Modifier (.+)$/u', fn($m) => $m[1] . ' 수정'],
        ['/^Retrait programmé : (.+)$/u', fn($m) => ($d = coreen_retrait($m[1])) ? '픽업 예정: ' . $d : null],
        ['/^Commande modifiée\. Changé : (.+)\.$/us', fn($m) => ($x = coreen_modifs($m[1])) !== null ? '주문을 수정했어요. 바뀐 내용: ' . $x . '.' : null],
        ['/^Étape (\d) sur 6, à faire : (.+)$/u', fn($m) => ($x = coreen_dico()[coreen_cle($m[2])] ?? null) !== null ? '6단계 중 ' . $m[1] . '단계, 지금 할 일: ' . $x : null],
        ['/^Confirmer la commande pour (.+) \?$/u', fn($m) => ($d = coreen_retrait($m[1])) ? $d . '로 주문을 확정할까요?' : null],
        ['/^Remise le (.+)$/u', fn($m) => ($d = $date($m[1])) ? $d . ' 전달 완료' : null],
        ['/^Livrée le (.+)$/u', fn($m) => ($d = $date($m[1])) ? $d . ' 배달 완료' : null],
        ['/^Annulée par le client(?:, (.+))?$/u', fn($m) => '고객이 취소' . (isset($m[1]) ? ': ' . $m[1] : '')],
        ['/^Annulée par Madame Cho(?:, (.+))?$/u', fn($m) => 'Madame Cho가 취소' . (isset($m[1]) ? ': ' . $m[1] : '')],
        ['/^par le client(?:, (.+))?$/u', fn($m) => '고객 요청' . (isset($m[1]) ? ': ' . $m[1] : '')],
        ['/^par Madame Cho(?:, (.+))?$/u', fn($m) => 'Madame Cho 결정' . (isset($m[1]) ? ': ' . $m[1] : '')],
        ['/^Reçue il y a (\d+) (h|jours) : le site promet une réponse sous 24 h\.$/u', fn($m) => $m[1] . ($m[2] === 'h' ? '시간' : '일') . ' 전에 접수됐어요. 사이트는 24시간 안에 답장한다고 약속해요.'],
        ['/^À répondre avant le (.+)\.$/u', fn($m) => ($d = $date($m[1])) ? $d . '까지 답장하세요.' : null],
        ['/^Proposition envoyée (.+?)( :|\.)$/u', fn($m) => ($d = coreen_relatif($m[1])) ? $d . ' 견적 발송' . ($m[2] === '.' ? '.' : ':') : null],
        ['/^sans nouvelles depuis (\d+) jours, une relance ou « sans suite » \?$/u', fn($m) => $m[1] . '일째 소식이 없어요. 다시 연락할까요, ‘진행 안 됨’으로 할까요?'],
        ['/^Avis Google reçu le (.+)\. Merci !$/u', fn($m) => ($d = $date($m[1])) ? $d . ' 구글 리뷰 받음. 감사해요!' : null],
        ['/^Email envoyé à (\\S+) \\((proposition|commande confirmée|rappel|message|merci)\\) : « (.*) »$/u', fn($m) => $m[1] . '에게 이메일 보냄 (' . ['proposition' => '견적', 'commande confirmée' => '주문 확정', 'rappel' => '픽업 알림', 'message' => '메시지', 'merci' => '감사'][$m[2]] . '): « ' . $m[3] . ' »'],
        ['/^Email envoyé depuis Gmail : « (.*) »$/u', fn($m) => 'Gmail에서 보낸 이메일: « ' . $m[1] . ' »'],
        ['/^Réponse de (.+) : « (.*) »( \\(rattachée à la main, extrait\\))?$/u', fn($m) => $m[1] . '의 답장: « ' . $m[2] . ' »' . (!empty($m[3]) ? ' (직접 연결, 일부)' : '')],
        ['/^(\\d+) nouvelles réponses$/u', fn($m) => '새 답장 ' . $m[1] . '개'],
        // Pastilles (08/11/2026, FR-041)
        ['/^Tout voir \\((\\d+)\\)$/u', fn($m) => '모두 보기 (' . $m[1] . ')'],
        ['/^Page (\\d+) sur (\\d+)$/u', fn($m) => $m[2] . '쪽 중 ' . $m[1] . '쪽'],
        ['/^(\\d+) autres changements$/u', fn($m) => '다른 변경 ' . $m[1] . '건'],
        ['/^\\((\\d+) à regarder\\)$/u', fn($m) => '(확인할 것 ' . $m[1] . '건)'],
        ['/^((?:jour du retrait|heure du retrait|moment|mode|prix final|acompte|gâteaux|gâteau personnalisé|demande du professionnel|canal|type|facture|moyen de paiement|vous a connue par)(?: : .+)?(?: ; .+)*)$/u', fn($m) => coreen_modifs($m[1])],
        // 14/11/2026 : la pastille du filtre « Vous a connue par : … » et l'origine d'une demande du site (QR code, lien d'Instagram, bouton de l'accueil)
        ['/^Vous a connue par : (.+)$/u', fn($m) => isset(KO_CONNU[$m[1]]) ? '알게 된 경로: ' . KO_CONNU[$m[1]] : null],
        ['/^Demande envoyée par le formulaire du site(?: après un scan du QR code(?: \\((.+?)\\))?| (après une arrivée par le lien de la page Instagram))?(?:, commencée par (.+))?$/u',
            fn($m) => '사이트 문의 양식으로 접수' . (!empty($m[2]) ? ' (인스타그램 프로필 링크로 방문)' : (str_contains($m[0], 'scan du QR code') ? ' (포장 QR 코드 스캔 후' . (!empty($m[1]) ? ', ' . $m[1] : '') . ')' : ''))
                    . (!empty($m[3]) ? ', 시작한 곳: ' . (KO_BOUTONS_SITE[$m[3]] ?? $m[3]) : '')],
        ['/^Préparer le mail \\(commande (MC-[0-9A-F-]+)\\)$/u', fn($m) => '이메일 준비하기 (주문 ' . $m[1] . ')'],
        ['/^Avis Google demandé le (.+)\.$/u', fn($m) => ($d = $date($m[1])) ? $d . ' 구글 리뷰 요청함.' : null],
        ['/^Avis reçu le (.+)\.$/u', fn($m) => ($d = $date($m[1])) ? $d . ' 리뷰 받음.' : null],
        ['/^Avis demandé le (.+)\.$/u', fn($m) => ($d = $date($m[1])) ? $d . ' 리뷰 요청함.' : null],
        ['/^Données personnelles effacées le (.+)\. Il ne reste que le numéro, les dates et les montants des commandes\.$/u',
            fn($m) => ($d = $date($m[1])) ? $d . ' 개인 정보 삭제됨. 고객 번호, 주문 날짜와 금액만 남아 있어요.' : null],
        ['/^Aucune commande ne correspond à « (.*) »\.$/u', fn($m) => '« ' . $m[1] . ' »에 맞는 주문이 없어요.'],
        ['/^Aucun client ne correspond à « (.*) »\.$/u', fn($m) => '« ' . $m[1] . ' »에 맞는 고객이 없어요.'],
        ['/^La référence « (.*) » n\'est pas dans la gestion\. (.+)$/u', fn($m) => '« ' . $m[1] . ' » 주문 번호는 관리 화면에 없어요. ' . $t($m[2])],
        ['/^Le client (CL-\d+) n\'existe pas\.$/u', fn($m) => $m[1] . ' 고객은 없어요.'],
        ['/^Problème : (.*)$/us', fn($m) => '문제: ' . $m[1]],
        ['/^Problème signalé : (.*)$/us', fn($m) => '문제 신고: ' . $m[1]],
        ['/^Problème résolu :\s?(.*)$/us', fn($m) => '문제 해결' . ($m[1] !== '' ? ': ' . $m[1] : '')],
        ['/^(\d)\. (.+)$/u', fn($m) => $m[1] . '. ' . $t($m[2])],
        // Connexion et compte
        ['/^Pour (\S+@\S+)\. Au moins (\d+) caractères : une petite phrase est plus facile à retenir et plus sûre\.$/u',
            fn($m) => $m[1] . ' 계정이에요. 최소 ' . $m[2] . '자. 짧은 문장이 기억하기 쉽고 더 안전해요.'],
        ['/^Le mot de passe doit faire au moins (\d+) caractères \(une phrase facile à retenir, par exemple\)\.$/u', fn($m) => '비밀번호는 최소 ' . $m[1] . '자여야 해요 (기억하기 쉬운 문장 등).'],
        ['/^Au moins (\d+) caractères, à garder dans Bitwarden\.$/u', fn($m) => '최소 ' . $m[1] . '자. Bitwarden에 저장해 두세요.'],
        ['/^Essai : l\'email qui serait parti à (.+)$/u', fn($m) => '테스트: ' . $m[1] . ' 주소로 보냈을 이메일'],
        ['/^Gestion Madame Cho · version du (.+)$/u', fn($m) => 'Madame Cho 관리 · ' . ($date($m[1]) ?? $m[1]) . ' 버전'],
        // Statistiques du site
        ['/^Meilleur jour : (.+), (' . $N . ') visites?\.$/u', fn($m) => ($d = $date($m[1])) ? '가장 많이 온 날: ' . $d . ', 방문 ' . $m[2] . '회.' : null],
        ['/^Aujourd\'hui : (' . $N . ') visites?\.$/u', fn($m) => '오늘: 방문 ' . $m[1] . '회.'],
        ['/^Mesure depuis le (.+)\.$/u', fn($m) => ($d = $date($m[1])) ? $d . '부터 측정해요.' : null],
        ['/^En détail : (.+)$/u', fn($m) => '자세히: ' . $m[1]],
        ['/^Matomo ne répond pas, code (\d+)$/', fn($m) => 'Matomo가 응답하지 않아요 (코드 ' . $m[1] . ')'],
        ['/^Lecture impossible pour l\'instant : (.+?)\.( Réessayez dans quelques minutes\.)?$/u', fn($m) => '지금은 읽을 수 없어요: ' . $t($m[1]) . '.' . (!empty($m[2]) ? ' 몇 분 뒤에 다시 해 보세요.' : '')],
        ['/^Lecture impossible pour l\'instant \((.+)\) : voici les chiffres lus à (\d{2}) h (\d{2})\.$/u', fn($m) => '지금은 읽을 수 없어요 (' . $t($m[1]) . '). ' . $m[2] . ':' . $m[3] . '에 읽은 숫자예요.'],
        ['/^Matomo, lu à (\d{2}) h (\d{2})\. Sans cookie ; les refus de mesure ne sont pas comptés\.$/u',
            fn($m) => 'Matomo, ' . $m[1] . ':' . $m[2] . '에 읽음. 쿠키 없이 측정하고, 거부한 방문자는 세지 않아요.'],
        // Paramètres
        ['/^La tâche de nuit ne passe plus depuis le (.+) : prévenez Olivier \(tâche planifiée OVH\)\.$/u', fn($m) => ($d = $date($m[1])) ? $d . '부터 야간 작업이 돌지 않아요. Olivier에게 알려 주세요 (OVH 예약 작업).' : null],
        // Messages après une action
        ['/^Étape changée : (.*)\.$/u', fn($m) => '단계를 바꿨어요: ' . $t($m[1]) . '.'],
        ['/^Le numéro (.+) ne correspond à aucun autre client\.$/u', fn($m) => $m[1] . ' 번호의 다른 고객이 없어요.'],
        ['/^Le doublon (.+) est fusionné dans cette fiche\.$/u', fn($m) => '중복 고객 ' . $m[1] . '을(를) 이 고객 정보에 합쳤어요.'],
        ['/^C\'est la même personne \? On garde la fiche (CL-\d+), la plus ancienne, avec les commandes et l\'historique des deux\.$/u',
            fn($m) => '같은 사람인가요? 더 오래된 ' . $m[1] . ' 고객 정보를 남기고, 두 고객의 주문과 기록을 모두 옮겨요.'],
        ['/^Les deux fiches sont fusionnées dans (CL-\d+)\.$/u', fn($m) => '두 고객 정보를 ' . $m[1] . '에 합쳤어요.'],
        // Restaurants : livraisons, relevé du mois, gamme pro
        ['/^(' . $E . ') HT$/u', fn($m) => $m[1] . ' (부가세 별도)'],
        ['/^(' . $E . ') HT ·$/u', fn($m) => $m[1] . ' (부가세 별도) ·'],
        ['/^· (' . $E . ') HT$/u', fn($m) => '· ' . $m[1] . ' (부가세 별도)'],
        ['/^Recette · coût (' . $E . ')(?: · marge (\d+) %)?$/u', fn($m) => '레시피 · 원가 ' . $m[1] . (isset($m[2]) ? ' · 마진 ' . $m[2] . ' %' : '')],
        ['/^(\d+) livrée\(s\)$/', fn($m) => '배달 완료 ' . $m[1] . '건'],
        ['/^(\d+) livraisons? pas encore « Livrées? » : hors total, à vérifier avant la facture\.$/u',
            fn($m) => '아직 ‘배달 완료’가 아닌 배달 ' . $m[1] . '건: 합계에서 빠져요. 청구서 전에 확인하세요.'],
        ['/^(\d+) livraisons? déjà facturées? \((.+)\), hors total\.$/u', fn($m) => '이미 청구한 배달 ' . $m[1] . '건 (' . $m[2] . '), 합계에서 빠져요.'],
        ['/^(\d+) à facturer$/', fn($m) => '청구할 배달 ' . $m[1] . '건'],
        ['/^(\d+) livraison\(s\) sur (\d+) facturée\(s\)\.$/u', fn($m) => '배달 ' . $m[2] . '건 중 ' . $m[1] . '건 청구함.'],
        ['/^(\d+) livraison\(s\) · (' . $E . ') HT · (' . $E . ') TTC$/u', fn($m) => '배달 ' . $m[1] . '건 · ' . $m[2] . ' (부가세 별도) · ' . $m[3] . ' (부가세 포함)'],
        ['/^Les livraisons \((\d+)\)$/', fn($m) => '배달 (' . $m[1] . ')'],
        ['/^(\d+) livraison\(s\)$/', fn($m) => '배달 ' . $m[1] . '건'],
        ['/^Noter la facture sur les (\d+) livraison\(s\) à facturer$/u', fn($m) => '청구할 배달 ' . $m[1] . '건에 청구서 적기'],
        ['/^(\d+) livraison\(s\) notée\(s\)(?: avec la facture (.+?))?(, payée\(s\))?\.$/u',
            fn($m) => '배달 ' . $m[1] . '건에 적었어요' . (($m[2] ?? '') !== '' ? ': 청구서 ' . $m[2] : '') . (!empty($m[3]) ? ', 결제 완료' : '') . '.'],
        ['/^[Ff]acture (.+), payée\.?$/u', fn($m) => '청구서 ' . $m[1] . ', 결제 완료'],
        ['/^[Ff]acture (.+), pas encore payée\.?$/u', fn($m) => '청구서 ' . $m[1] . ', 아직 결제 안 됨'],
        ['/^Relevé de (' . $ML . ') (\d{4})$/u', fn($m) => $m[2] . '년 ' . coreen_mois($m[1]) . ' 내역서'],
        ['/^Voir le relevé de (' . $ML . ') (\d{4})$/u', fn($m) => $m[2] . '년 ' . coreen_mois($m[1]) . ' 내역서 보기'],
        ['/^Aucune livraison en (' . $ML . ') (\d{4})\.$/u', fn($m) => $m[2] . '년 ' . coreen_mois($m[1]) . '에는 배달이 없어요.'],
        ['/^‹ (' . $ML . ') (\d{4})$/u', fn($m) => '‹ ' . $m[2] . '년 ' . coreen_mois($m[1])],
        ['/^(' . $ML . ') (\d{4}) ›$/u', fn($m) => $m[2] . '년 ' . coreen_mois($m[1]) . ' ›'],
        ['/^Livraison prévue : (.+)$/u', fn($m) => ($r = coreen_retrait($m[1])) ? '배달 예정: ' . $r : null],
        ['/^Livrée le (.+)$/u', fn($m) => ($d = $date($m[1])) ? $d . ' 배달 완료' : null],
        ['/^Commande créée, sur la fiche de (.+) \((CL-\d+)\), retrouvée par son (email|téléphone)\.$/u',
            fn($m) => '주문을 만들었어요. ' . ($m[3] === 'email' ? '이메일' : '전화번호') . '로 이미 아는 고객이라 ' . $m[1] . ' (' . $m[2] . ') 고객 정보에 넣었어요.'],
        ['/^Ce client a encore (\d+) commande\(s\) en cours : terminez-les ou annulez-les avant d\'effacer\.$/u', fn($m) => '이 고객은 아직 진행 중인 주문이 ' . $m[1] . '건 있어요. 삭제하기 전에 끝내거나 취소하세요.'],
        ['/^La recette « (.*) » est vide\.$/u', fn($m) => '« ' . $m[1] . ' » 레시피가 비어 있어요.'],
        ['/^« (.*) » existe déjà\.$/u', fn($m) => '« ' . $m[1] . ' »은(는) 이미 있어요.'],
        ['/^Invitation envoyée à (.+) \(lien valable 3 jours\)\.$/u', fn($m) => $m[1] . ' 주소로 초대를 보냈어요 (링크는 3일 동안 유효해요).'],
        ['/^Fait : (\d+) demande\(s\) anonymisée\(s\), (\d+) client\(s\) effacé\(s\), (\d+) ligne\(s\) de journal supprimée\(s\)\.$/u',
            fn($m) => '완료: 문의 ' . $m[1] . '건 익명 처리, 고객 ' . $m[2] . '명 삭제, 기록 ' . $m[3] . '줄 삭제.'],
        ['/^Clé non enregistrée : (.+)\.$/u', fn($m) => '키를 저장하지 않았어요: ' . $t($m[1]) . '.'],
        ['/^Reprise : (\d+) client\(s\) créé\(s\), (\d+) déjà connu\(s\), (\d+) commande\(s\) créée\(s\), (\d+) déjà présente\(s\)\.$/u',
            fn($m) => '가져오기: 고객 ' . $m[1] . '명 생성, ' . $m[2] . '명은 이미 있음, 주문 ' . $m[3] . '건 생성, ' . $m[4] . '건은 이미 있음.'],
        ['/^À revoir : (.+)$/u', fn($m) => '다시 볼 것: ' . $m[1]],
        // Reprise (07/11/2026) : message après l'import et « Dernières reprises »
        ['/^Import réussi : (.+)\.$/u', fn($m) => ($r = coreen_reprise($m[1])) !== null ? '가져오기 성공: ' . $r . '.' : null],
        ['/^Import fait, avec (\d+) point\(s\) à revoir : (.+)\.$/u', fn($m) => ($r = coreen_reprise($m[2])) !== null ? '가져오기 완료, 확인할 점 ' . $m[1] . '개: ' . $r . '.' : null],
        ['/^(\d+ client\(s\) créé\(s\), .+)\.$/u', fn($m) => ($r = coreen_reprise($m[1])) !== null ? $r . '.' : null],
        ['/^Import échoué, rien n\'a été enregistré : (.+)\.$/u', fn($m) => '가져오기 실패, 아무것도 저장되지 않았어요: ' . (KO_REPRISE_RAISONS[$m[1]] ?? $m[1]) . '.'],
        ['/^Rien n\'a été enregistré : (.+)\.$/u', fn($m) => '아무것도 저장되지 않았어요: ' . (KO_REPRISE_RAISONS[$m[1]] ?? $m[1]) . '.'],
        ['/^La reprise a échoué : rien n\'a été enregistré\.(.*)$/u', fn($m) => '가져오기에 실패했어요. 아무것도 저장되지 않았어요.' . $m[1]],
        // Assistant et rapports
        ['/^Pas de réponse : (.+)\.$/u', fn($m) => '답이 없어요: ' . $t($m[1]) . '.'],
        ['/^demande refusée par l\'API(?: \((.+)\))?$/u', fn($m) => 'API가 요청을 거부했어요' . (isset($m[1]) ? ' (' . $m[1] . ')' : '')],
        ['/^réponse inattendue de l\'API \(code (\d+)\)$/u', fn($m) => 'API에서 뜻밖의 응답이 왔어요 (코드 ' . $m[1] . ')'],
        ['/^le nombre de questions du jour est atteint \((\d+)\) : à demain, ou prévenez Olivier$/u', fn($m) => '오늘 질문 한도(' . $m[1] . '개)에 도달했어요. 내일 다시 하거나 Olivier에게 알려 주세요'],
        ['/^Envoyé le (.+) à contact@madamecho\.com$/u', fn($m) => ($d = $date($m[1])) ? $d . ' contact@madamecho.com으로 보냄' : null],
        ['/^Ce mois-ci : (\d+) question\(s\) · ≈ (.+) \$$/u', fn($m) => '이번 달: 질문 ' . $m[1] . '건 · ≈ ' . $m[2] . ' $'],
        ['/^Ce mois-ci : (\d+) question\(s\)$/u', fn($m) => '이번 달: 질문 ' . $m[1] . '건'],
        ['/^(\d+) question\(s\)$/u', fn($m) => '질문 ' . $m[1] . '건'],
        ['/^le plafond du mois est atteint \((\d+) \$\) : prévenez Olivier$/u', fn($m) => '이번 달 한도(' . $m[1] . ' $)에 도달했어요. Olivier에게 알려 주세요'],
        ['/^le plafond du mois serait dépassé par cette question \((\d+) \$\) : prévenez Olivier$/u', fn($m) => '이 질문으로 이번 달 한도(' . $m[1] . ' $)를 넘게 돼요. Olivier에게 알려 주세요'],
        ['/^Plafond enregistré : (\d+) \$ par mois\.$/u', fn($m) => '한도를 저장했어요: 한 달 ' . $m[1] . ' $.'],
        ['/^(\d+) question\(s\) · ≈ (.+) \$$/u', fn($m) => '질문 ' . $m[1] . '건 · ≈ ' . $m[2] . ' $'],
        ['/^Rapport envoyé à Olivier : (.+)$/u', fn($m) => 'Olivier에게 보고서 보냄: ' . $m[1]],
        ['/^(\d+) paiement\(s\) rapproché\(s\) avec Qonto\.$/u', fn($m) => '결제 ' . $m[1] . '건을 Qonto와 대조했어요.'],
        ['/^Montant à retrouver : ([\d  .,]+ ?€)\.$/u', fn($m) => '찾을 금액: ' . $m[1] . '.'],
        ['/^Rapprochée avec Qonto : (.+)$/u', fn($m) => 'Qonto와 대조 완료: ' . (coreen_encaissements($m[1]) ?? $m[1])],
        // Rapprochement automatique (13/11/2026)
        ['/^Rapprochée automatiquement avec Qonto : (.+)$/u', fn($m) => 'Qonto와 자동 대조: ' . (coreen_encaissements($m[1]) ?? $m[1])],
        ['/^((?:Tap to Pay|[Rr]emise de chèques|[Vv]irement) du \d{2}\/\d{2}\/\d{4} \(.+\))$/u', fn($m) => coreen_encaissements($m[1])],
        ['/^Payée le (.+)$/u', fn($m) => ($d = $date($m[1])) ? $d . ' 결제' : null],
        ['/^Retrouvé : ([\d .,]+ ?€)$/u', fn($m) => '찾음: ' . $m[1]],
        ['/^[Pp]as expliqué : ([\d .,]+ ?€)$/u', fn($m) => '설명되지 않음: ' . $m[1]],
        ['/^Retrouvés tout seuls ces 30 derniers jours \((\d+)\)$/u', fn($m) => '최근 30일 동안 알아서 찾은 결제 (' . $m[1] . ')'],
        ['/^Payés avant le suivi automatique \((\d+)\)$/u', fn($m) => '자동 확인 전에 결제된 주문 (' . $m[1] . ')'],
        ['/^Mis de côté \((\d+)\)$/u', fn($m) => '제외한 입금 (' . $m[1] . ')'],
        ['/^Et (\d+) autre\(s\) au Rapprochement\.$/u', fn($m) => '대조 화면에 ' . $m[1] . '건 더 있어요.'],
        ['/^Qonto relu\. (\d+) paiement\(s\) retrouvé\(s\) tout seul\(s\)\.$/u', fn($m) => 'Qonto를 다시 읽었어요. 결제 ' . $m[1] . '건을 알아서 찾았어요.'],
        ['/^Qonto n\'a pas pu être lu : (.+)\.$/u', fn($m) => 'Qonto를 읽지 못했어요: ' . $t($m[1]) . '.'],
        ['/^(\d+) paiements rapprochés avec Qonto\.$/u', fn($m) => '결제 ' . $m[1] . '건을 Qonto와 대조했어요.'],
        ['/^(\d+) commandes notées payées par virement et rapprochées avec Qonto\.$/u', fn($m) => '주문 ' . $m[1] . '건을 계좌 이체 결제로 표시하고 Qonto와 대조했어요.'],
        ['/^Moyen de paiement noté : (.+)$/u', fn($m) => '결제 수단 기록: ' . $t($m[1])],
        ['/^Moyen de paiement corrigé : (.+) → (.+)$/u', fn($m) => '결제 수단 수정: ' . $t($m[1]) . ' → ' . $t($m[2])],
        ['/^Encaissement Qonto mis de côté : (.+) \(([\d .,]+ ?€)\)$/u', fn($m) => 'Qonto 입금 제외: ' . $t($m[1]) . ' (' . $m[2] . ')'],
        ['/^Vérifiée hors Qonto : (.+)$/u', fn($m) => 'Qonto 밖에서 확인: ' . $m[1]],
        ['/^Lecture Qonto : (.+)\.$/u', fn($m) => 'Qonto 읽기: ' . implode(' · ', array_map(fn($x) => coreen_lecture_qonto($x) ?? $t($x), explode(' · ', $m[1]))) . '.'],
        // Historique
        ['/^Fiche modifiée : (.+)$/u', fn($m) => '고객 정보 수정: ' . coreen_champs($m[1])],
        ['/^Majuscules ajoutées au nom : (.+)$/u', fn($m) => '이름에 대문자 추가: ' . $m[1]],
        ['/^Commande modifiée : (.+)$/u', fn($m) => '주문 수정: ' . coreen_champs($m[1])],
        ['/^Fiche produit modifiée : (.+)$/u', fn($m) => '제품 시트 수정: ' . coreen_champs($m[1])],
        ['/^Doublon (.+) fusionné dans cette fiche$/u', fn($m) => '중복 고객 ' . $m[1] . ' 합침'],
        ['/^Pas la même personne que (CL-\d+)$/u', fn($m) => $m[1] . ' 고객과 다른 사람'],
        ['/^Gamme pro : (.+)$/u', fn($m) => '업체용 제품: ' . str_replace([' ajouté, ', ' HT', 'prix ', '(ancien nom : '], [' 추가, ', ' (부가세 별도)', '가격 ', '(이전 이름: '], $m[1])],
        ['/^Ajouté à la fiche : (.+)$/u', fn($m) => '고객 정보에 추가: ' . preg_replace(['/(^|, )email /u', '/(^|, )téléphone /u'], ['$1이메일 ', '$1전화번호 '], $m[1])],
        ['/^Données personnelles effacées : (.+)$/u', fn($m) => '개인 정보 삭제: ' . $t($m[1])],
        ['/^Commande saisie à la main \((.*)\)$/u', fn($m) => '직접 입력한 주문 (' . $t($m[1]) . ')'],
        ['/^Copie de (.+)$/u', fn($m) => $m[1] . ' 복사본'],
        ['/^Purge : (\d+) demande\(s\) anonymisée\(s\), (\d+) client\(s\) effacé\(s\), (\d+) ligne\(s\) de journal$/u', fn($m) => '정리: 문의 ' . $m[1] . '건 익명 처리, 고객 ' . $m[2] . '명 삭제, 기록 ' . $m[3] . '줄 삭제'],
        ['/^Reprise : (\d+) client\(s\) créé\(s\), (\d+) repris, (\d+) commande\(s\) créée\(s\), (\d+) déjà présente\(s\)$/u', fn($m) => '가져오기: 고객 ' . $m[1] . '명 생성, ' . $m[2] . '명 기존, 주문 ' . $m[3] . '건 생성, ' . $m[4] . '건은 이미 있음'],
        ['/^Export CSV des (commandes|clients)$/u', fn($m) => ($m[1] === 'clients' ? '고객' : '주문') . ' CSV 내보내기'],
        ['/^Invitation envoyée à (.+)$/u', fn($m) => $m[1] . ' 주소로 초대 보냄'],
        ['/^Compte de (.+) créé \(première connexion\)$/u', fn($m) => $m[1] . ' 계정 생성 (첫 접속)'],
        ['/^Compte (.+) (réactivé|désactivé)$/u', fn($m) => $m[1] . ' 계정 ' . ($m[2] === 'réactivé' ? '다시 활성화' : '비활성화')],
        ['/^Mot de passe choisi par (.+)$/u', fn($m) => $m[1] . ' 비밀번호 설정'],
        ['/^Recette (.+) : (.+) ajouté$/u', fn($m) => '레시피 ' . $m[1] . ': ' . $m[2] . ' 추가'],
        ['/^Recette (.+) : (.+) retiré$/u', fn($m) => '레시피 ' . $m[1] . ': ' . $m[2] . ' 뺌'],
        ['/^Recette (.+) copiée de (.+) × (.+)$/u', fn($m) => '레시피 ' . $m[1] . ': ' . $m[2] . '에서 복사 (× ' . $m[3] . ')'],
        ['/^(.+?) : (?:prix (.+?) → (' . $E . '))?(?:, )?(?:allergènes : (.+))?$/u', function ($m) {
            if (($m[2] ?? '') === '' && ($m[4] ?? '') === '') return null;
            $x = [];
            if (($m[2] ?? '') !== '') $x[] = '가격 ' . $m[2] . ' → ' . $m[3];
            if (($m[4] ?? '') !== '') $x[] = '알레르기 유발 성분: ' . ($m[4] === 'aucun' ? '없음' : (coreen_allergenes($m[4]) ?? $m[4]));
            return $m[1] . ': ' . implode(', ', $x);
        }],
        // Une liste d'allergènes seule, « Gluten, Lait » (carte de l'assistant)
        ['/^\p{Lu}[^,]*(?:, \p{Lu}[^,]*)*$/u', fn($m) => coreen_allergenes($m[0])],
        // Écran Obligations (spécification 004)
        ['/^En retard depuis le (.+)$/u', fn($m) => ($d = coreen_date($m[1])) ? $d . '부터 늦음' : null],
        ['/^Avant le (.+)$/u', fn($m) => ($d = coreen_date($m[1])) ? $d . ' 전까지' : null],
        ['/^Aujourd\'hui, (.+)$/u', fn($m) => ($d = coreen_date($m[1])) ? '오늘, ' . $d : null],
        ['/^Pour le (.+)$/u', fn($m) => ($d = coreen_date($m[1])) ? $d . '까지' : null],
        ['/^Fait le (.+)$/u', fn($m) => ($d = coreen_date($m[1])) ? $d . ' 완료' : null],
        ['/^Envoyé le (.+), réponse attendue · échéance du (.+) passée$/u', fn($m) => ($d = coreen_date($m[1])) && ($e = coreen_date($m[2])) ? $d . ' 보냄, 답 기다림 · 기한 ' . $e . ' 지남' : null],
        ['/^Échéance modifiée\.(?: Démarches ouvertes mises à jour : (\d+)\.)?(?: Démarches à revoir \(date d\'avant\) : (\d+)\.)?$/u',
         fn($m) => '정기 일정을 수정했어요.' . (($m[1] ?? '') !== '' ? ' 열린 할 일 ' . $m[1] . '개를 고쳤어요.' : '') . (($m[2] ?? '') !== '' ? ' 다시 볼 할 일(수정 전 날짜): ' . $m[2] . '개.' : '')],
        ['/^Mail du lundi « Obligations de la semaine » \((\d{4}-S\d{2})\) : (l\'envoi a échoué|envoyé|en cours)\.$/u',
         fn($m) => '월요일 메일 ‘이번 주 의무’ (' . $m[1] . '): ' . ['l\'envoi a échoué' => '보내지 못했어요.', 'envoyé' => '보냈어요.', 'en cours' => '보내는 중이에요.'][$m[2]]],
        ['/^Envoyé le (.+), réponse attendue$/u', fn($m) => ($d = coreen_date($m[1])) ? $d . ' 보냄, 답 기다림' : null],
        ['/^Prochaine : (.+)$/u', fn($m) => ($d = coreen_date($m[1])) ? '다음: ' . $d : null],
        ['/^Rappel (\d+) jours avant$/u', fn($m) => $m[1] . '일 전 알림'],
        ['/^(\d+) jours avant$/u', fn($m) => $m[1] . '일 전'],
        ['/^(Haute|Normale|Basse) · importante : preuve obligatoire$/u', fn($m) => ['Haute' => '높음', 'Normale' => '보통', 'Basse' => '낮음'][$m[1]] . ' · 중요: 증빙 필수'],
        ['/^Dernière reprise : (.+)$/u', fn($m) => ($d = coreen_date($m[1])) ? '최근 넣은 날: ' . $d : null],
        ['/^Reprise : (\d+) démarche\(s\) et (\d+) échéance\(s\) ajoutée\(s\), (\d+) doublon\(s\) écarté\(s\)(?:, lignes refusées : ([\d, ]+))?\.$/u',
         fn($m) => '넣기: 할 일 ' . $m[1] . '개, 정기 일정 ' . $m[2] . '개 추가, 중복 ' . $m[3] . '개 제외' . (isset($m[4]) ? ', 거절된 줄: ' . $m[4] : '') . '.'],
        ['/^(\d+) sur (\d+)$/u', fn($m) => $m[2] . '번 중 ' . $m[1] . '번'],
        ['/^Relevés de froid du jour : (\d+) sur (\d+)$/u', fn($m) => '오늘 온도 기록: ' . $m[2] . '번 중 ' . $m[1] . '번'],
        ['/^(\d+) hors plage$/u', fn($m) => '범위 밖 ' . $m[1] . '번'],
        ['/^(\d+) corrigé\(s\)$/u', fn($m) => '수정 ' . $m[1] . '개'],
        ['/^(\d+) froid$/u', fn($m) => '온도 ' . $m[1] . '번'],
        ['/^(\d+) réception\(s\)$/u', fn($m) => '입고 ' . $m[1] . '개'],
        ['/^(\d+) fournée\(s\)$/u', fn($m) => '생산 ' . $m[1] . '개'],
        ['/^(\d+) livraison\(s\)$/u', fn($m) => '배달 ' . $m[1] . '개'],
        ['/^Date limite : (.+)$/u', fn($m) => ($d = coreen_date($m[1])) ? '유통기한: ' . $d : null],
        ['/^(Départ|Arrivée) (\d{2}:\d{2})$/u', fn($m) => ($m[1] === 'Départ' ? '출발 ' : '도착 ') . $m[2]],
        ['/^(-?[\d,]+ °C) à (-?[\d,]+ °C)$/u', fn($m) => $m[1] . ' ~ ' . $m[2]],
        ['/^(-?[\d,]+ °C) ou (moins|plus)$/u', fn($m) => $m[1] . ($m[2] === 'moins' ? ' 이하' : ' 이상')],
        ['/^Fournée notée : lot (.+)\.$/u', fn($m) => '생산을 기록했어요: 로트 ' . $m[1] . '.'],
        ['/^Jour concerné : (.+)\.$/u', fn($m) => ($d = coreen_date($m[1])) ? '해당 날짜: ' . $d . '.' : null],
        ['/^Les relevés et les photos sont gardés (\d+) ans, puis effacés par la tâche de nuit\.$/u', fn($m) => '기록과 사진은 ' . $m[1] . '년 동안 보관한 뒤 밤 작업이 지워요.'],
        ['/^Température hors plage \((.+)\) : écrivez ce que vous avez fait \(porte fermée, produits déplacés ou jetés, réglage…\)\.$/u', fn($m) => '범위 밖 온도예요 (' . (coreen_motif($m[1]) ?? $m[1]) . '). 어떻게 했는지 적어 주세요 (문 닫음, 제품을 옮기거나 버림, 온도 조절…).'],
        ['/^(\d+) erreur\(s\)$/u', fn($m) => '오류 ' . $m[1] . '개'],
        ['/^Le script n\'a rien changé au dernier passage : (.+)\. Prévenez Olivier\.$/u', fn($m) => '지난 실행에서 스크립트가 아무것도 바꾸지 않았어요 (' . $m[1] . '). Olivier에게 알려 주세요.'],
        ['/^(\d+) contacts · (\d+) ajoutés · (\d+) modifiés · (\d+) retirés$/u', fn($m) => '연락처 ' . $m[1] . '개 · 추가 ' . $m[2] . ' · 수정 ' . $m[3] . ' · 삭제 ' . $m[4]],
        ['/^Problème clos le (.+)$/u', fn($m) => ($d = coreen_date($m[1])) ? $d . ' 문제 끝남' : null],
        ['/^Lot (\d{6}-[A-Z0-9]+-\d+)\.$/u', fn($m) => '로트 ' . $m[1] . '.'],
        ['/^Fait le (.+) à (\d{2}:\d{2})$/u', fn($m) => ($d = coreen_date($m[1])) ? $d . ' ' . $m[2] . ' 완료' : null],
        ['/^Semaine du (.+)$/u', fn($m) => ($d = coreen_date(rtrim($m[1], '.'))) ? $d . ' 주' . (str_ends_with($m[1], '.') ? '.' : '') : null],
        ['/^Document n° (\d+)\.$/u', fn($m) => '서류 ' . $m[1] . '번.'],
        ['/^(\d+) gâteau\(x\) sans poids : kilos incomplets$/u', fn($m) => '무게 없는 케이크 ' . $m[1] . '개: 킬로그램이 불완전해요'],
        ['/^(\d+) à saisir$/u', fn($m) => $m[1] . '개 입력 필요'],
        ['/^Proposé d\'après la recette : (\d+) g\. Pesez une pièce finie si possible\.$/u', fn($m) => '레시피 기준 제안: ' . $m[1] . ' g. 가능하면 완성된 케이크를 재 주세요.'],
        ['/^Plus loin que ([\d,]+) km$/u', fn($m) => $m[1] . ' km보다 멀어요'],
        ['/^Valable jusqu\'au (.+)$/u', fn($m) => ($d = coreen_date($m[1])) ? $d . '까지 유효' : null],
        ['/^Confirmés le (.+)$/u', fn($m) => ($d = coreen_date($m[1])) ? $d . ' 확인됨' : null],
        ['/^Liens proposés : (\d+)(?: ; lignes refusées : ([\d, ]+))?\.$/u', fn($m) => '제안한 링크: ' . $m[1] . '개' . (!empty($m[2]) ? ', 거부된 줄: ' . $m[2] : '') . '.'],
        ['/^Restaurant n° (\d+)\.$/u', fn($m) => '레스토랑 ' . $m[1] . '번.'],
        ['/^(\d+) commande\(s\) sur mesure sans poids : kilos incomplets$/u', fn($m) => '무게 없는 맞춤 주문 ' . $m[1] . '개: 킬로그램이 불완전해요'],
        ['/^Sans objet, noté le (.+) à (\d{2}:\d{2})$/u', fn($m) => ($d = coreen_date($m[1])) ? $d . ' ' . $m[2] . ' 해당 없음으로 기록' : null],
        ['/^« Pas de production » est noté, mais (\d+) commande\(s\) sont retirées ou livrées ce jour-là\.$/u', fn($m) => '‘생산 없음’이 기록되어 있지만, 이날 찾아가거나 배달한 주문이 ' . $m[1] . '개 있어요.'],
        ['/^(\d+) commande\(s\) confirmée\(s\) ou remise\(s\) aujourd\'hui : le froid reste à relever\. Si une commande est annulée, changez-la d\'abord\.$/u', fn($m) => '오늘 확정되거나 전달된 주문이 ' . $m[1] . '개 있어요. 냉장 온도는 기록해야 해요. 취소된 주문이면 먼저 주문을 바꾸세요.'],
        ['/^Le lot (\S+) a un problème en cours : il ne se livre plus\. Retirez-le de la livraison \(Plus › Hygiène › la fiche du lot\)\.$/u', fn($m) => '로트 ' . $m[1] . '에 문제가 진행 중이라 더 이상 배송하지 않아요. 배송에서 빼 주세요 (더보기 › 위생 › 로트 기록).'],
        ['/^Modifiée : (.+)$/u', fn($m) => '수정됨: ' . (['quoi' => '할 일', 'où' => '어디서', 'pourquoi' => '왜', 'pour qui' => '누구의 일', 'échéance' => '기한', 'date à confirmer' => '날짜 확인 필요', 'rappel' => '알림', 'priorité' => '우선순위', 'importante' => '중요', 'origine' => '어디서 온 일', 'état' => '상태'][$m[1]] ?? $m[1])],
    ];
    return $p;
}

/** La traduction d'un texte de l'interface, ou null s'il n'est pas connu (il reste alors en français). */
function coreen_texte(string $s): ?string {
    $r = coreen_traduction($s);
    return $r === null ? null : (preg_replace('/(\d) (%|€)/u', "$1\u{00A0}$2", $r) ?? $r);   // « 68 % », « 28 € » : jamais coupés
}
function coreen_traduction(string $s): ?string {
    $s = coreen_cle($s);
    if ($s === '' || !preg_match('/\p{L}/u', $s)) return null;
    $d = coreen_dico();
    if (isset($d[$s])) return $d[$s];
    if (($r = coreen_motif($s)) !== null) return $r;
    // Morceaux séparés par « · » (une référence, un canal, une date…)
    if (str_contains($s, '·')) {
        $m = preg_split('/(\s*·\s*)/u', $s, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];
        $ok = false;
        foreach ($m as $i => $x) {
            if ($i % 2 || $x === '') continue;
            $y = $d[$x] ?? coreen_motif($x);
            if ($y !== null) { $m[$i] = $y; $ok = true; }
        }
        if ($ok) return implode('', $m);
    }
    // Plusieurs phrases
    if (preg_match('/[.!?] \p{Lu}/u', $s)) {
        $ph = preg_split('/(?<=[.!?])\s+(?=\p{Lu})/u', $s) ?: [];
        if (count($ph) > 1) {
            $ok = false;
            foreach ($ph as $i => $x) { $y = $d[$x] ?? coreen_motif($x); if ($y !== null) { $ph[$i] = $y; $ok = true; } }
            if ($ok) return implode(' ', $ph);
        }
    }
    return null;
}
function coreen_motif(string $s): ?string {
    foreach (coreen_motifs() as [$re, $f]) {
        if (preg_match($re, $s, $m)) {
            $r = $f($m);
            if ($r !== null) return $r;
        }
    }
    return null;
}

/* ---------- La page finie ---------- */
/** Traduit les textes et quelques attributs (placeholder, aria-label, title, alt, data-confirmer) hors des zones protégées ; jamais « label » (les noms des gâteaux dans les listes). */
function coreen_html(string $html): string {
    $parts = preg_split('/(<[^>]*>)/', $html, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
    if (!$parts) return $html;
    $vides = ['area' => 1, 'base' => 1, 'br' => 1, 'col' => 1, 'embed' => 1, 'hr' => 1, 'img' => 1, 'input' => 1, 'link' => 1, 'meta' => 1, 'source' => 1, 'track' => 1, 'wbr' => 1];
    $fermes = ['textarea' => 1, 'pre' => 1, 'script' => 1, 'style' => 1, 'code' => 1];
    $pile = [];       // éléments ouverts : [nom, protégé, titre de la page]
    $proteges = 0;
    $tete = false;
    foreach ($parts as $i => $p) {
        if ($p[0] === '<' && isset($p[1]) && $p[1] !== ' ') {
            if ($p[1] === '!' || $p[1] === '?') continue;
            if ($p[1] === '/') {
                $nom = strtolower(trim(substr($p, 2, -1)));
                for ($j = count($pile) - 1; $j >= 0; $j--) {
                    if ($pile[$j][0] !== $nom) continue;
                    while (count($pile) > $j) { $x = array_pop($pile); if ($x[1]) $proteges--; }
                    break;
                }
                if ($nom === 'head') $tete = false;
                continue;
            }
            if (!preg_match('/^<([a-zA-Z][a-zA-Z0-9\-]*)/', $p, $m)) continue;
            $nom = strtolower($m[1]);
            if ($nom === 'head') $tete = true;
            $protege = isset($fermes[$nom]) || str_contains($p, ' translate="no"');
            if (!$proteges && !$protege) $parts[$i] = coreen_attributs($p);
            // Un champ de saisie protégé (on y tape en français) garde son contenu, mais son indication (placeholder) est de l'interface
            elseif (!$proteges && ($nom === 'textarea' || $nom === 'input')) $parts[$i] = coreen_attributs($p, 'placeholder');
            if (!isset($vides[$nom]) && !str_ends_with($p, '/>')) {
                $pile[] = [$nom, $protege, $tete && $nom === 'title'];
                if ($protege) $proteges++;
            }
            continue;
        }
        if ($proteges || trim($p) === '') continue;
        $haut = $pile ? $pile[count($pile) - 1] : null;
        $parts[$i] = $haut && $haut[2] ? coreen_titre($p) : coreen_noeud($p);
    }
    $html = implode('', $parts);
    return preg_replace('/<html lang="fr"/', '<html lang="ko"', $html, 1) ?? $html;
}
function coreen_noeud(string $t): string {
    if (!preg_match('/\p{L}/u', $t) || !preg_match('/^(\s*)(.*?)(\s*)$/su', $t, $m)) return $t;
    $k = coreen_texte(html_entity_decode($m[2], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    return $k === null ? $t : $m[1] . htmlspecialchars($k, ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8') . $m[3];
}
function coreen_titre(string $t): string {
    $s = html_entity_decode($t, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $fin = ' · Gestion Madame Cho';
    if (str_ends_with($s, $fin)) { $x = substr($s, 0, -strlen($fin)); $s = (coreen_texte($x) ?? $x) . ' · Madame Cho 관리'; }
    else $s = coreen_texte($s) ?? $s;
    return htmlspecialchars($s, ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function coreen_attributs(string $tag, string $noms = 'placeholder|aria-label|title|alt|data-confirmer'): string {
    if (!preg_match('/\s(?:' . $noms . ')="/', $tag)) return $tag;
    return preg_replace_callback('/(\s(?:' . $noms . ')=")([^"]*)(")/', function ($m) {
        $k = coreen_texte(html_entity_decode($m[2], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        return $k === null ? $m[0] : $m[1] . htmlspecialchars($k, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . $m[3];
    }, $tag) ?? $tag;
}
