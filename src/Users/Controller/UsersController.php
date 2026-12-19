<?php

namespace Olz\Users\Controller;

use Olz\Common\Utils\AuthUtils;
use Olz\Common\Utils\HttpUtils;
use Olz\Users\Components\OlzUserDetail\OlzUserDetail;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class UsersController extends AbstractController {
    #[Route('/benutzer')]
    public function users(
        Request $request,
        LoggerInterface $logger,
        HttpUtils $httpUtils,
    ): Response {
        return $httpUtils->measure($request, [], function () {
            $out = 'TODO';
            return new Response($out);
        });
    }

    #[Route('/benutzer/ich')]
    public function me(
        Request $request,
        LoggerInterface $logger,
        AuthUtils $authUtils,
        HttpUtils $httpUtils,
        OlzUserDetail $olzUserDetail,
    ): Response {
        return $httpUtils->measure($request, [], function () use ($olzUserDetail, $authUtils) {
            $out = $olzUserDetail->getHtml([
                'id' => $authUtils->getCurrentUser()?->getId() ?? 0,
            ]);
            return new Response($out);
        });
    }

    #[Route('/benutzer/{id}', requirements: ['id' => '\d+'])]
    public function user(
        Request $request,
        LoggerInterface $logger,
        HttpUtils $httpUtils,
        OlzUserDetail $olzUserDetail,
        int $id,
    ): Response {
        return $httpUtils->measure($request, [], function () use ($olzUserDetail, $id) {
            $out = $olzUserDetail->getHtml(['id' => $id]);
            return new Response($out);
        });
    }
}
