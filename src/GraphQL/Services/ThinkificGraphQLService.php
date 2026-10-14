<?php

namespace WooNinja\ThinkificSaloon\GraphQL\Services;

use Saloon\Contracts\Authenticator;
use WooNinja\LMSContracts\Contracts\LMSServiceInterface;
use WooNinja\ThinkificSaloon\GraphQL\Auth\ThinkificAuthenticator;
use WooNinja\ThinkificSaloon\GraphQL\Connectors\ThinkificConnector;
use WooNinja\ThinkificSaloon\GraphQL\Interfaces\Thinkific;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Users\Me;


final class ThinkificGraphQLService implements Thinkific, LMSServiceInterface
{
    private string $token;
    private ?string $subdomain;
    private ThinkificConnector|bool $connector = false;
    private Authenticator|bool $authenticator = false;

    public UserService $users;

    public GroupService $groups;

    public CourseService $courses;
    public AssignmentService $assignments;
    public SurveyService $surveys;
    public CertificateService $certificates;
    public ProductService $products;
    public QuizService $quizzes;
    public CommunityService $community;

    public TeamService $team;
    public CustomRoleService $custom_roles;
    public CategoryService $categories;
    public BundleService $bundles;

    public function __construct(string $token, ?string $subdomain = null)
    {
        $this->token = $token;
        $this->subdomain = $subdomain;

        $this->boot();

    }

    public function boot(): void
    {
        $this->users = new UserService($this);

        $this->groups = new GroupService($this);

        $this->courses = new CourseService($this);

        $this->assignments = new AssignmentService($this);

        $this->surveys = new SurveyService($this);

        $this->certificates = new CertificateService($this);

        $this->products = new ProductService($this);
        $this->quizzes = new QuizService($this);
        $this->community = new CommunityService($this);

        $this->team = new TeamService($this);
        $this->custom_roles = new CustomRoleService($this);
        $this->categories = new CategoryService($this);
        $this->bundles = new BundleService($this);
    }

    /**
     * @return ThinkificConnector
     */
    public function connector(): ThinkificConnector
    {
        if ($this->connector) {
            return $this->connector;
        }

        /**
         * Default Connector
         */
        return (new ThinkificConnector($this->subdomain))
            ->authenticate($this->authenticator());

    }

    /**
     * @return Authenticator
     */
    public function authenticator(): Authenticator
    {
        if ($this->authenticator) {
            return $this->authenticator;
        }

        return new ThinkificAuthenticator(
            $this->token
        );
    }

    /**
     * Dynamically set the Connector
     *
     * @param ThinkificConnector $connector
     * @return void
     */
    public function setConnector(ThinkificConnector $connector): void
    {
        $this->connector = $connector;
    }

    /**
     * Dynamically set the Authenticator
     *
     * @param Authenticator $authenticator
     * @return void
     */
    public function setAuthenticator(Authenticator $authenticator): void
    {
        $this->authenticator = $authenticator;
    }

    public function getProviderName(): string
    {
        return 'thinkific_graphql';
    }

    public function isConnected(): bool
    {
        try {
            return $this->connector()
                ->send(new Me())
                ->dtoOrFail();
        } catch (\Throwable $e) {
            return false;
        }
    }
}