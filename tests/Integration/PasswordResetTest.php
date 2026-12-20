<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Model\Factory\MailerFactory;
use App\Model\User\Entity\PasswordResetToken;
use App\Model\User\Enum\UserStatus;
use App\Model\User\Exception\InvalidResetTokenException;
use App\Model\User\Facade\PasswordResetFacade;
use App\Model\User\Facade\UserProfileFacade;
use App\Model\User\Repository\PasswordResetTokenRepository;
use App\Model\User\Repository\UserRepository;
use App\Model\User\Service\PasswordResetMailer;
use App\Model\User\Service\PasswordService;
use Contributte\Translation\Translator;
use Nette\Application\LinkGenerator;
use Nette\Mail\Mailer;
use Nette\Mail\Message;
use Psr\Log\NullLogger;
use Tester\Assert;
use Tracy\ILogger;

require __DIR__ . '/IntegrationTestCase.php';

class PasswordResetTest extends IntegrationTestCase
{
	/** @var \ArrayObject<int, Message> */
	private \ArrayObject $sent;

	/** @var \ArrayObject<int, mixed> */
	private \ArrayObject $errors;

	protected function setUp(): void
	{
		parent::setUp();
		$this->sent = new \ArrayObject();
		$this->errors = new \ArrayObject();
	}

	public function testPasswordIsChangedOnceWithMailedLink(): void
	{
		$user = $this->createUser();
		$facade = $this->createFacade();
		$facade->requestReset('user@example.com');

		$token = $this->getMailedToken();
		Assert::true($facade->isTokenValid($token));
		$facade->resetPassword($token, 'brand new password');

		$passwords = $this->container->getByType(PasswordService::class);
		Assert::true($passwords->verify('brand new password', $this->reloadUser($user->id)->passwordHash));
		Assert::exception(fn () => $facade->resetPassword($token, 'once more'), InvalidResetTokenException::class);
	}

	public function testOnlyTheHashIsStored(): void
	{
		$this->createUser();
		$this->createFacade()->requestReset('user@example.com');

		$stored = $this->em->getConnection()->fetchOne('SELECT token_hash FROM password_reset_token');
		Assert::same(hash('sha256', $this->getMailedToken()), $stored);
	}

	public function testNothingIsSentToUnknownOrInactiveUsers(): void
	{
		$user = $this->createUser();
		$user->status = UserStatus::Banned;
		$this->em->flush();

		$facade = $this->createFacade();
		$facade->requestReset('user@example.com');
		$facade->requestReset('nobody@example.com');

		Assert::count(0, $this->sent);
	}

	public function testRepeatedRequestsDoNotFloodTheMailbox(): void
	{
		$this->createUser();
		$facade = $this->createFacade();
		$facade->requestReset('user@example.com');
		$facade->requestReset('user@example.com');

		Assert::count(1, $this->sent);
	}

	public function testLinkExpires(): void
	{
		$user = $this->createUser();
		$token = new PasswordResetToken($user, hash('sha256', 'secret'));
		$token->createdAt = new \DateTimeImmutable('-61 minutes');
		$this->em->persist($token);
		$this->em->flush();

		Assert::false($this->createFacade()->isTokenValid('secret'));
	}

	public function testBannedUserCannotUseTheLink(): void
	{
		$user = $this->createUser();
		$facade = $this->createFacade();
		$facade->requestReset('user@example.com');

		$user->status = UserStatus::Banned;
		$this->em->flush();

		Assert::false($facade->isTokenValid($this->getMailedToken()));
	}

	public function testProductionNeverBuildsLinksFromTheRequest(): void
	{
		$this->createUser();
		$this->createFacade(appUrl: null)->requestReset('user@example.com');

		Assert::count(0, $this->sent);
		Assert::type(\LogicException::class, $this->errors[0]);
	}

	private function getMailedToken(): string
	{
		$match = \Nette\Utils\Strings::match(
			$this->sent[0]->getBody(),
			'~https://app\.example\.com/password/reset/([0-9a-f]{64})~',
		);
		Assert::type('array', $match);

		return $match[1];
	}

	private function createFacade(?string $appUrl = 'https://app.example.com'): PasswordResetFacade
	{
		$mailer = new class ($this->sent) implements Mailer {
			/** @param \ArrayObject<int, Message> $sent */
			public function __construct(private \ArrayObject $sent)
			{
			}

			public function send(Message $mail): void
			{
				$this->sent[] = $mail;
			}
		};
		$mailerFactory = new class ($mailer) extends MailerFactory {
			public function __construct(private Mailer $mailer)
			{
				parent::__construct(['from' => 'info@example.com']);
			}

			public function create(): Mailer
			{
				return $this->mailer;
			}
		};
		$errorLogger = new class ($this->errors) implements ILogger {
			/** @param \ArrayObject<int, mixed> $errors */
			public function __construct(private \ArrayObject $errors)
			{
			}

			public function log(mixed $value, string $level = self::INFO)
			{
				$this->errors[] = $value;
			}
		};

		return new PasswordResetFacade(
			$this->container->getByType(UserRepository::class),
			$this->container->getByType(PasswordResetTokenRepository::class),
			$this->container->getByType(UserProfileFacade::class),
			new PasswordResetMailer(
				$appUrl,
				false,
				$mailerFactory,
				$this->container->getByType(LinkGenerator::class),
				$this->container->getByType(Translator::class),
			),
			new NullLogger(),
			$errorLogger,
		);
	}
}

(new PasswordResetTest())->run();
