<?php
declare(strict_types=1);

namespace TestApp\Controller;

use Cake\Http\Response;
use Cake\ORM\TableRegistry;

/**
 * Users controller exercising conditional view variables.
 */
class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Cake\Http\Response
     */
    public function index(): Response
    {
        $usersTable = TableRegistry::getTableLocator()->get('Users');
        $users = $usersTable->find()->limit(15)->all();

        $whatever = 'first';

        if ($this->request->getQuery('name') !== null) {
            $whatever = 'second';

            if ($this->request->getQuery('nameasdfsd') !== null) {
                $whatever = 'third';

                $this->set(['users' => $users, 'whatever' => $whatever]);

                return $this->render('users/empty');
            }
        } elseif ($this->request->getQuery('asdf') !== null) {
            $whatever = 'fourth';
        }

        if ($this->request->getQuery('whatever') !== null) {
            $this->set([
                'whatever' => $whatever,
                'users' => $users,
            ]);

            return $this->render('users/index');
        }

        $this->set(['users' => $users]);

        return $this->render('users/index');
    }

    /**
     * Build view data from query parameters.
     *
     * @return \Cake\Http\Response
     */
    public function builder(): Response
    {
        $data = [
            'company' => 'Acme',
        ];

        if ($this->request->getQuery('name') !== null) {
            $data['name'] = (string)$this->request->getQuery('name');
        }

        if ($this->request->getQuery('email') !== null) {
            $data['email'] = (string)$this->request->getQuery('email');
        }

        $this->set($data);

        return $this->render('users/update');
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Cake\Http\Response
     */
    public function create(): Response
    {
        return $this->render('users/create');
    }
}
